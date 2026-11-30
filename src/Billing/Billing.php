<?php

declare(strict_types=1);

namespace App\Billing;

use App\Api\PublicUrl;
use App\Entity\Plan;
use App\Entity\Subscription;
use App\Repository\InstanceSettingsRepository;
use App\Repository\PlanRepository;
use App\Repository\SubscriptionRepository;
use App\Server\AgentException;
use App\Server\AuditLog;
use App\Server\MailServerAgent;
use App\Server\SecurityNotifier;
use App\Server\ServiceMailer;
use Psr\Log\LoggerInterface;

/**
 * Subscribing, changing plan, cancelling. Stripe is the authority: whatever
 * an event says, the subscription is read again from it.
 */
final readonly class Billing
{
    public function __construct(
        private Stripe $stripe,
        private SubscriptionRepository $subscriptions,
        private PlanRepository $plans,
        private Plans $current,
        private InstanceSettingsRepository $instance,
        private MailServerAgent $agent,
        private SecurityNotifier $notifier,
        private ServiceMailer $mailer,
        private AuditLog $audit,
        private PublicUrl $url,
        private LoggerInterface $logger,
    ) {
    }

    public function isAvailable(): bool
    {
        return $this->current->enabled() && $this->stripe->isConfigured();
    }

    public function subscription(string $owner): ?Subscription
    {
        return $this->subscriptions->forOwner($owner);
    }

    /** Address of Stripe's payment page. */
    public function checkout(string $owner, Plan $plan, string $interval, string $locale): string
    {
        $price = 'year' === $interval ? $plan->stripeYearly : $plan->stripeMonthly;
        if (!$plan->active || $plan->isFree() || '' === $price) {
            throw new StripeException('This plan cannot be bought.');
        }
        $subscription = $this->subscriptions->forOwner($owner);
        if (true === $subscription?->isPaid() && $subscription->isInForce()) {
            return $this->portal($owner);
        }
        $session = $this->stripe->post('/v1/checkout/sessions', [
            'mode' => 'subscription',
            'line_items' => [['price' => $price, 'quantity' => 1]],
            'client_reference_id' => $owner,
            'subscription_data' => ['metadata' => ['owner' => $owner]],
            'success_url' => $this->url->base().'/settings/plan?paid=1',
            'cancel_url' => $this->url->base().'/settings/plan',
            'locale' => $locale,
        ] + (null === $subscription?->customerId ? ['customer_email' => $owner] : ['customer' => $subscription->customerId]));

        return (string) ($session['url'] ?? throw new StripeException('Payment failed.'));
    }

    /** Stripe's page: cards, invoices, change of plan. */
    public function portal(string $owner): string
    {
        $customer = $this->subscriptions->forOwner($owner)->customerId ?? throw new StripeException('No payment yet.');
        $session = $this->stripe->post('/v1/billing_portal/sessions', ['customer' => $customer, 'return_url' => $this->url->base().'/settings/plan']);

        return (string) ($session['url'] ?? throw new StripeException('Payment failed.'));
    }

    /** At the end of what is paid. */
    public function cancel(string $owner): void
    {
        $subscription = $this->paid($owner);
        $this->sync($this->stripe->post('/v1/subscriptions/'.$subscription->subscriptionId, ['cancel_at_period_end' => 'true']), $owner);
        $this->audit->record('billing.cancel', $owner);
        $this->notifier->alert($owner, 'Your subscription is cancelled', 'Your subscription will not be renewed. You keep your plan until {date}. This message confirms that we received your cancellation.', ['date' => $subscription->periodEnd?->format('Y-m-d') ?? '-']);
    }

    public function resume(string $owner): void
    {
        $subscription = $this->paid($owner);
        $this->sync($this->stripe->post('/v1/subscriptions/'.$subscription->subscriptionId, ['cancel_at_period_end' => 'false']), $owner);
        $this->audit->record('billing.resume', $owner);
    }

    /** Within 14 days: ends now; the refund is made by a person. */
    public function withdraw(string $owner): void
    {
        $subscription = $this->paid($owner);
        if (!$subscription->canWithdraw()) {
            throw new StripeException('The 14 days to withdraw are over. You can cancel instead.');
        }
        $id = (string) $subscription->subscriptionId;
        $this->stripe->post('/v1/subscriptions/'.$id, ['cancel_at_period_end' => 'true', 'metadata' => ['withdrawn' => 'yes']]);
        $subscription->status = 'canceled';
        $subscription->ending = true;
        $this->subscriptions->save($subscription);
        $this->apply($owner);
        $this->audit->record('billing.withdraw', $owner, ['subscription' => $id]);
        $this->notifier->alert($owner, 'Your withdrawal was received', 'You withdrew from your subscription. It is ended, and you will be refunded by the same means within 14 days. This message confirms that we received your request.');
        $support = $this->instance->current()->supportAddress;
        if ('' !== $support) {
            try {
                $this->mailer->send($support, 'Refund: '.$owner, "{$owner} withdrew from subscription {$id}. Refund it in Stripe within 14 days, then cancel it there at once.");
            } catch (AgentException $e) {
                $this->logger->error('Refund request not sent: {error}', ['error' => $e->getMessage()]);
            }
        }
    }

    /** A plan given by an administrator; null to take it back. */
    public function give(string $owner, ?Plan $plan, ?\DateTimeImmutable $until): void
    {
        $subscription = $this->subscriptions->forOwner($owner) ?? new Subscription($owner);
        if ($subscription->isPaid() && $subscription->isInForce()) {
            throw new \InvalidArgumentException('This account pays for its plan: change it in Stripe.');
        }
        $subscription->plan = $plan;
        $subscription->status = null === $plan ? '' : 'given';
        $subscription->periodEnd = $until;
        $subscription->subscriptionId = null;
        $subscription->ending = false;
        $this->subscriptions->save($subscription);
        $this->apply($owner);
    }

    /**
     * @param array<string, mixed> $event
     */
    public function handle(array $event): void
    {
        $object = $event['data']['object'] ?? [];
        if (!\is_array($object)) {
            return;
        }
        $type = (string) ($event['type'] ?? '');
        if ('checkout.session.completed' === $type && 'subscription' === ($object['mode'] ?? '') && \is_string($object['subscription'] ?? null)) {
            $this->sync($this->stripe->get('/v1/subscriptions/'.rawurlencode($object['subscription'])), (string) ($object['client_reference_id'] ?? ''));

            return;
        }
        if (str_starts_with($type, 'customer.subscription.') && \is_string($object['id'] ?? null)) {
            $this->sync($this->stripe->get('/v1/subscriptions/'.rawurlencode($object['id'])), '');

            return;
        }
        if ('invoice.payment_failed' === $type && \is_string($object['customer'] ?? null)) {
            $subscription = $this->subscriptions->findOneBy(['customerId' => $object['customer']]);
            if (null !== $subscription) {
                $this->notifier->alert($subscription->owner, 'Payment refused', 'The payment of your subscription was refused. Check your card in Settings › Plan; it will be tried again.');
            }
        }
    }

    /**
     * @param array<string, mixed> $data a Stripe subscription
     */
    private function sync(array $data, string $owner): void
    {
        $id = (string) ($data['id'] ?? '');
        $subscription = $this->subscriptions->findOneBy(['subscriptionId' => $id]);
        $owner = $subscription->owner ?? mb_strtolower($owner ?: (string) ($data['metadata']['owner'] ?? ''));
        if ('' === $id || '' === $owner) {
            return;
        }
        $subscription ??= $this->subscriptions->forOwner($owner) ?? new Subscription($owner);
        // An old subscription that ends must not replace the current one.
        if (null !== $subscription->subscriptionId && $subscription->subscriptionId !== $id && $subscription->isInForce()) {
            return;
        }
        $item = $data['items']['data'][0] ?? [];
        $subscription->subscriptionId = $id;
        $subscription->customerId = \is_string($data['customer'] ?? null) ? $data['customer'] : $subscription->customerId;
        $subscription->status = 'yes' === ($data['metadata']['withdrawn'] ?? '') ? 'canceled' : (string) ($data['status'] ?? '');
        $subscription->plan = $this->plans->byPrice((string) ($item['price']['id'] ?? '')) ?? $subscription->plan;
        $subscription->interval = 'year' === ($item['price']['recurring']['interval'] ?? '') ? 'year' : 'month';
        $subscription->ending = true === ($data['cancel_at_period_end'] ?? false) || null !== ($data['cancel_at'] ?? null);
        $end = $item['current_period_end'] ?? $data['current_period_end'] ?? null;
        $subscription->periodEnd = \is_int($end) ? new \DateTimeImmutable('@'.$end) : $subscription->periodEnd;
        $start = $data['start_date'] ?? null;
        $subscription->startedAt = \is_int($start) ? new \DateTimeImmutable('@'.$start) : $subscription->startedAt ?? new \DateTimeImmutable();
        $this->subscriptions->save($subscription);
        $this->apply($owner);
    }

    /** The storage of the plan. Never less than what is used is taken away: the mailbox is only full. */
    /** The storage of a plan changed: for those who have it. */
    public function applyToAll(Plan $plan): void
    {
        foreach ($this->subscriptions->findBy(['plan' => $plan]) as $subscription) {
            if ($subscription->isInForce()) {
                $this->apply($subscription->owner);
            }
        }
    }

    private function apply(string $owner): void
    {
        $plan = $this->current->of($owner);
        if (null === $plan || !$this->agent->isConfigured()) {
            return;
        }
        try {
            $this->agent->setQuota($owner, $plan->quotaMb);
        } catch (AgentException $e) {
            $this->logger->error('Quota not changed: {error}', ['error' => $e->getMessage(), 'address' => $owner]);
        }
    }

    private function paid(string $owner): Subscription
    {
        $subscription = $this->subscriptions->forOwner($owner);

        return true === $subscription?->isPaid() ? $subscription : throw new StripeException('No subscription.');
    }
}
