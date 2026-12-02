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
        private \App\Repository\NotificationRepository $notifications,
        private \App\Repository\AdventClaimRepository $claims,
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
        // A discount running now is a coupon "forever": it stays on the
        // subscription through every version of the plan (see sync()).
        $promo = $plan->promo();
        $metadata = ['owner' => $owner] + ($promo > 0 ? ['discount_percent' => (string) $promo, 'discount_label' => $plan->promoLabel, 'discount_plan' => (string) $plan->id] : []);
        // A discount of the Advent calendar, on the first payment only; one
        // running for everyone (kept for good) is better and goes first.
        $gift = $promo > 0 ? null : $this->claims->discount($owner, $plan, new \DateTimeImmutable());
        if (null !== $gift) {
            $metadata['advent_claim'] = (string) $gift->id;
        }
        $session = $this->stripe->post('/v1/checkout/sessions', [
            'mode' => 'subscription',
            'line_items' => [['price' => $price, 'quantity' => 1]],
            'client_reference_id' => $owner,
            'subscription_data' => ['metadata' => $metadata],
        ] + ($promo > 0 ? ['discounts' => [['coupon' => $this->coupon($plan)]]] : []) + (null !== $gift ? ['discounts' => [['coupon' => $this->adventCoupon($gift)]]] : []) + [
            'success_url' => $this->url->base().'/settings/plan?paid=1',
            'cancel_url' => $this->url->base().'/settings/plan',
            'locale' => $locale,
        ] + (null === $subscription?->customerId ? ['customer_email' => $owner] : ['customer' => $subscription->customerId]));

        return (string) ($session['url'] ?? throw new StripeException('Payment failed.'));
    }

    /** The Stripe coupon of a plan's discount, made once per percent. */
    private function coupon(Plan $plan): string
    {
        if ('' !== $plan->stripeCoupon && $plan->stripeCouponPercent === $plan->promoPercent) {
            return $plan->stripeCoupon;
        }
        $coupon = $this->stripe->post('/v1/coupons', [
            'percent_off' => (string) $plan->promoPercent,
            'duration' => 'forever',
            'name' => mb_substr('' !== $plan->promoLabel ? $plan->promoLabel : $plan->name.' −'.$plan->promoPercent.' %', 0, 40),
            'metadata' => ['plan' => (string) $plan->id],
        ], 'coupon-plan-'.$plan->id.'-'.$plan->promoPercent);
        $plan->stripeCoupon = \is_string($coupon['id'] ?? null) ? $coupon['id'] : throw new StripeException('Payment failed.');
        $plan->stripeCouponPercent = $plan->promoPercent;
        $this->plans->save($plan);

        return $plan->stripeCoupon;
    }

    /** A coupon for one payment, made once per gift of the Advent calendar. */
    private function adventCoupon(\App\Entity\AdventClaim $gift): string
    {
        $coupon = $this->stripe->post('/v1/coupons', [
            'percent_off' => (string) $gift->amount,
            'duration' => 'once',
            'name' => mb_substr('Advent −'.$gift->amount.' %', 0, 40),
            'metadata' => ['advent_claim' => (string) $gift->id],
        ], 'coupon-advent-'.$gift->id);

        return \is_string($coupon['id'] ?? null) ? $coupon['id'] : throw new StripeException('Payment failed.');
    }

    /**
     * Money taken off the next payment (days offered): a credit on the
     * customer's balance, which Stripe uses before charging the card.
     */
    public function credit(string $owner, int $cents, string $key): void
    {
        $subscription = $this->paid($owner);
        $this->stripe->post('/v1/customers/'.rawurlencode((string) $subscription->customerId).'/balance_transactions', [
            'amount' => (string) -$cents,
            'currency' => strtolower($this->instance->current()->currency),
            'description' => 'Advent calendar',
        ], $key);
        $this->audit->record('billing.credit', $owner, ['cents' => $cents]);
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

    /**
     * What Stripe would charge now to move a subscription to another price
     * for the rest of the period, in cents (below 0: a credit), the discount
     * and earlier changes not yet paid included; null when it cannot tell.
     */
    public function previewChange(string $owner, Plan $to): ?int
    {
        $subscription = $this->subscriptions->forOwner($owner);
        $price = $to->stripePrice($subscription->interval ?? 'month');
        if (true !== $subscription?->isPaid() || '' === $price || !$this->stripe->isConfigured()) {
            return null;
        }
        try {
            $item = $this->item($subscription);
            $preview = $this->stripe->post('/v1/invoices/create_preview', [
                'customer' => (string) $subscription->customerId,
                'subscription' => (string) $subscription->subscriptionId,
                'subscription_details' => ['items' => [['id' => $item, 'price' => $price]], 'proration_behavior' => 'always_invoice'],
            ]);

            // The total, not what is due: a lower price gives a credit (below 0).
            return \is_int($preview['total'] ?? null) ? $preview['total'] : null;
        } catch (StripeException $e) {
            $this->logger->warning('No preview of a plan change: {error}', ['error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Moves a paid subscription to the price of another plan. A higher price
     * is charged now for what is left of the period only, and the change
     * happens once it is paid (Stripe's "pending" updates); when that share
     * is too small to charge alone ($later), it is added to the next payment
     * and the change is made at once. A lower price credits the days left at
     * the higher one on the next payment: a rise then a fall within a period
     * cost only the time each price was had. The discount of the
     * subscription, a coupon on it, applies to the new price by itself.
     *
     * @return string|null a page of Stripe where the difference is paid, when
     *                     the card needs the person (3-D Secure), or null
     *                     when the change is made
     *
     * @throws StripeException
     */
    public function changePrice(string $owner, Plan $to, string $key, bool $later = false): ?string
    {
        $subscription = $this->paid($owner);
        $from = $subscription->plan ?? throw new StripeException('No subscription.');
        $price = $to->stripePrice($subscription->interval);
        if ('' === $price) {
            throw new StripeException('This plan cannot be bought.');
        }
        $more = $to->price($subscription->interval) > $from->price($subscription->interval);
        $now = $more && !$later;
        $data = $this->stripe->post('/v1/subscriptions/'.$subscription->subscriptionId, [
            'items' => [['id' => $this->item($subscription), 'price' => $price]],
            'proration_behavior' => $now ? 'always_invoice' : 'create_prorations',
            'payment_behavior' => $now ? 'pending_if_incomplete' : 'allow_incomplete',
            'expand' => ['latest_invoice'],
            'metadata' => ['plan_update' => (string) $to->id],
        ], 'plan-update-'.$key);
        if ($now && \is_array($data['pending_update'] ?? null)) {
            $url = $data['latest_invoice']['hosted_invoice_url'] ?? null;
            $this->audit->record('billing.plan_update_pending', $owner, ['plan' => $to->name]);

            return \is_string($url) && str_starts_with($url, 'https://') ? $url : throw new StripeException('The payment of the difference failed. Check your card in Settings › Plan.');
        }
        $this->sync($data, $owner);
        $this->audit->record('billing.plan_update', $owner, ['plan' => $to->name, 'version' => $to->version]);

        return null;
    }

    /** A plan given, or one whose price does not change: only the options move. */
    public function moveTo(string $owner, Plan $to): void
    {
        $subscription = $this->subscriptions->forOwner($owner) ?? throw new \InvalidArgumentException('No plan to update.');
        $subscription->plan = $to;
        $this->subscriptions->save($subscription);
        $this->apply($owner);
        $this->audit->record('billing.plan_update', $owner, ['plan' => $to->name, 'version' => $to->version]);
    }

    private function item(Subscription $subscription): string
    {
        $data = $this->stripe->get('/v1/subscriptions/'.rawurlencode((string) $subscription->subscriptionId));
        $item = $data['items']['data'][0]['id'] ?? null;

        return \is_string($item) ? $item : throw new StripeException('No subscription.');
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
        // An account on an earlier version keeps it while it pays the same price:
        // that version may share its price with the plan as it is now.
        $price = (string) ($item['price']['id'] ?? '');
        $kept = null !== $subscription->plan && '' !== $price && \in_array($price, [$subscription->plan->stripeMonthly, $subscription->plan->stripeYearly], true);
        $previous = $subscription->plan;
        [$previousInterval, $previousDiscount] = [$subscription->interval, $subscription->discountPercent];
        $subscription->plan = $kept ? $subscription->plan : $this->plans->byPrice($price) ?? $subscription->plan;
        // The difference was paid on Stripe's page: the choice is made.
        if (null !== $previous && null !== $subscription->plan && $previous->successor === $subscription->plan) {
            foreach ($this->notifications->findBy(['recipient' => $subscription->owner, 'kind' => \App\Entity\Notification::PLAN, 'previous' => $previous, 'answer' => '']) as $notice) {
                [$notice->answer, $notice->answeredAt] = ['updated', new \DateTimeImmutable()];
                $notice->readAt ??= new \DateTimeImmutable();
            }
        }
        $subscription->interval = 'year' === ($item['price']['recurring']['interval'] ?? '') ? 'year' : 'month';
        $metadata = \is_array($data['metadata'] ?? null) ? $data['metadata'] : [];
        $subscription->discountPercent = max(0, min(90, (int) ($metadata['discount_percent'] ?? 0)));
        $subscription->discountLabel = mb_substr((string) ($metadata['discount_label'] ?? ''), 0, 60);
        // A discount stays as long as the plan is kept, its new versions
        // included; taking another plan (Stripe's page) ends it.
        $given = $this->plans->find((int) ($metadata['discount_plan'] ?? 0));
        if ($subscription->discountPercent > 0 && null !== $subscription->plan && null !== $given && $given->family() !== $subscription->plan->family()) {
            try {
                $this->stripe->post('/v1/subscriptions/'.$id, ['discounts' => '', 'metadata' => ['discount_percent' => '', 'discount_label' => '', 'discount_plan' => '']], 'discount-end-'.$id.'-'.$subscription->plan->id);
                $this->audit->record('billing.discount_end', $subscription->owner, ['plan' => $subscription->plan->name]);
                [$subscription->discountPercent, $subscription->discountLabel] = [0, ''];
            } catch (StripeException $e) {
                $this->logger->error('Discount not ended: {error}', ['error' => $e->getMessage(), 'address' => $subscription->owner]);
            }
        }
        $this->adventDiscount($subscription, $previous, $previousInterval, $previousDiscount, $metadata, $id);
        $subscription->ending = true === ($data['cancel_at_period_end'] ?? false) || null !== ($data['cancel_at'] ?? null);
        $end = $item['current_period_end'] ?? $data['current_period_end'] ?? null;
        $subscription->periodEnd = \is_int($end) ? new \DateTimeImmutable('@'.$end) : $subscription->periodEnd;
        $start = $data['start_date'] ?? null;
        $subscription->startedAt = \is_int($start) ? new \DateTimeImmutable('@'.$start) : $subscription->startedAt ?? new \DateTimeImmutable();
        $this->subscriptions->save($subscription);
        $this->apply($owner);
    }

    /** The storage of a plan changed: for those who have it. */
    public function applyToAll(Plan $plan): void
    {
        foreach ($this->subscriptions->findBy(['plan' => $plan]) as $subscription) {
            if ($subscription->isInForce()) {
                $this->apply($subscription->owner);
            }
        }
    }

    /** The storage changed by something else than the plan (a gift of the calendar). */
    public function refreshQuota(string $owner): void
    {
        $this->apply($owner);
    }

    /**
     * A discount of the Advent calendar used: at the first payment (its
     * coupon was on the payment page), or now, on a move to a better plan,
     * for the next payment. Never when the next payment would be lower than
     * what the account paid before the move.
     *
     * @param array<mixed> $metadata
     */
    private function adventDiscount(Subscription $subscription, ?Plan $previous, string $previousInterval, int $previousDiscount, array $metadata, string $id): void
    {
        $taken = $this->claims->find((int) ($metadata['advent_claim'] ?? 0));
        if (null !== $taken && $taken->owner === $subscription->owner && !$taken->used) {
            $taken->used = true;
            $this->claims->save($taken);

            return;
        }
        $plan = $subscription->plan;
        if (null === $previous || null === $plan || $previous->family() === $plan->family() || !\App\Seasonal\Advent::better($plan->family(), $previous->family())) {
            return;
        }
        $gift = $this->claims->discount($subscription->owner, $plan, new \DateTimeImmutable());
        $monthly = static fn (Plan $p, string $interval, int $percent): int => intdiv(Plan::discounted($p->price($interval), $percent) * ('year' === $interval ? 1 : 12), 12);
        if (null === $gift || $monthly($plan, $subscription->interval, $gift->amount) <= $monthly($previous, $previousInterval, $previousDiscount)) {
            return;
        }
        try {
            $this->stripe->post('/v1/subscriptions/'.$id, ['discounts' => [['coupon' => $this->adventCoupon($gift)]], 'metadata' => ['advent_claim' => (string) $gift->id]], 'advent-move-'.$gift->id);
            $gift->used = true;
            $this->claims->save($gift);
            $this->audit->record('billing.advent_discount', $subscription->owner, ['plan' => $plan->name, 'percent' => $gift->amount]);
        } catch (StripeException $e) {
            $this->logger->error('Advent discount not applied: {error}', ['error' => $e->getMessage(), 'address' => $subscription->owner]);
        }
    }

    /** The storage of the plan, and what the calendar gave. Never less than what is used is taken away: the mailbox is only full. */
    private function apply(string $owner): void
    {
        $plan = $this->current->of($owner);
        if (null === $plan || !$this->agent->isConfigured()) {
            return;
        }
        try {
            $this->agent->setQuota($owner, $plan->quotaMb + $this->claims->total($owner, 'storage'));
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
