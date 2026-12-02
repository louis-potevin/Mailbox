<?php

declare(strict_types=1);

namespace App\Billing;

use App\Entity\Notification;
use App\Entity\Plan;
use App\Entity\Subscription;
use App\Repository\NotificationRepository;
use App\Repository\SubscriptionRepository;
use App\Server\AuditLog;
use App\Server\SecurityNotifier;
use Doctrine\ORM\EntityManagerInterface;

/**
 * When the terms of a plan change, the accounts that have it keep what they
 * agreed to: the terms as they were become an earlier version, theirs, and
 * they are told. Each one then keeps it, or takes the plan as it is now:
 * after seeing every change, and saying so. A higher price is paid for the
 * rest of the period before the change; a lower one is the next payment.
 */
final readonly class PlanVersions
{
    /** Option => whether more is better (false: fewer minutes between checks is better). */
    /**
     * Below this (in cents), the difference is not charged at once: a card
     * payment of a few cents costs more than it brings, and Stripe refuses
     * charges under 0.50 €. It is added to the next payment instead.
     */
    public const int SMALLEST_CHARGE = 100;

    public const array OPTIONS = [
        'quotaMb' => true, 'aliases' => true, 'spaces' => true, 'transfers' => true, 'receiveMinutes' => false, 'filters' => true,
        'sendPerHour' => true, 'api' => true, 'apiPerHour' => true, 'apiPerDay' => true, 'apiPerMonth' => true, 'beta' => true,
    ];

    public function __construct(
        private EntityManagerInterface $em,
        private SubscriptionRepository $subscriptions,
        private NotificationRepository $notifications,
        private Billing $billing,
        private SecurityNotifier $mail,
        private AuditLog $audit,
    ) {
    }

    /**
     * Whether saving the plan changes what an account pays or gets.
     *
     * @param array<string, mixed> $before the plan's values as loaded
     */
    public static function termsChanged(Plan $plan, array $before): bool
    {
        return array_any(Plan::TERMS, static fn (string $field): bool => \array_key_exists($field, $before) && $before[$field] != $plan->{$field});
    }

    /**
     * Called before a changed plan is saved: the accounts having it are moved
     * to a copy of the terms they agreed to, and told.
     *
     * @param array<string, mixed> $before the plan's values as loaded
     *
     * @return int how many accounts keep the earlier version
     */
    public function keep(Plan $plan, array $before, string $by): int
    {
        if (null === $plan->id || !self::termsChanged($plan, $before)) {
            return 0;
        }
        $earlier = $plan->keepAsEarlierVersion();
        foreach ([...Plan::TERMS, 'name', 'tagline'] as $field) {
            if (\array_key_exists($field, $before)) {
                $earlier->{$field} = $before[$field];
            }
        }
        // Only the accounts for which something changes keep the earlier
        // version and are told; the others simply have the plan as it is now.
        $having = array_values(array_filter(
            $this->subscriptions->findBy(['plan' => $plan]),
            static fn (Subscription $s): bool => $s->isInForce() && self::changesFor($s, $earlier, $plan),
        ));
        if ([] === $having) {
            return 0;
        }
        ++$plan->version;
        $this->em->persist($earlier);
        $batch = bin2hex(random_bytes(8));
        $notices = [];
        foreach ($having as $subscription) {
            $subscription->plan = $earlier;
            $notice = new Notification($subscription->owner, $batch);
            [$notice->kind, $notice->level, $notice->previous, $notice->sender, $notice->link] = [Notification::PLAN, 'important', $earlier, mb_strtolower($by), '/settings/plan/update'];
            // What the administration lists; accounts read it in their own language.
            $notice->title = mb_substr('Plan '.$plan->name.' changed', 0, Notification::TITLE_MAX);
            $notices[] = $notice;
            $this->em->persist($notice);
        }
        $this->em->flush();
        foreach ($having as $subscription) {
            $this->mail->notice($subscription->owner, 'Your plan {plan} changes: you choose', "The people who run this service changed the plan {plan}. Nothing changes for you unless you want: you keep your current plan, its options and its price.\n\nTo see what changes and choose, open Settings › Plan.", ['{plan}' => $plan->name]);
        }
        $this->audit->record('plan.version', $plan->name, ['version' => $plan->version, 'kept_by' => \count($having)]);

        return \count($having);
    }

    /**
     * Whether going from one version to the other changes something for this
     * account: an option, or, when it pays, what it pays for its own period
     * (its discount counted) or the Stripe price it is billed at. A monthly
     * subscriber is not concerned by a new yearly price, nor an account
     * given its plan by any price.
     */
    public static function changesFor(Subscription $subscription, Plan $from, Plan $to): bool
    {
        if (array_any(array_keys(self::OPTIONS), static fn (string $field): bool => $from->{$field} != $to->{$field})) {
            return true;
        }

        return $subscription->isPaid() && ($subscription->priceOf($from) !== $subscription->priceOf($to)
            || $from->stripePrice($subscription->interval) !== $to->stripePrice($subscription->interval));
    }

    /**
     * What taking the plan as it is now would change for an account, or null
     * when it has the plan as it is (or no plan to update).
     *
     * Prices are what this account pays: its discount, if it has one, stays.
     * "now" is the difference for the days left in the period (Stripe
     * prorates to the second); "later" when it is too small to charge alone
     * and goes with the next payment. "credit", for a lower price: the days
     * left at the higher one, taken off the next payment.
     *
     * @return array{from: Plan, to: Plan, interval: string, paid: bool, options: list<array{field: string, before: int|bool, after: int|bool, better: bool}>, less: bool, before: int, after: int, discount: int, label: string, now: int|null, credit: int|null, exact: bool, later: bool, next: \DateTimeImmutable|null, terms: string}|null
     */
    public function offer(string $owner): ?array
    {
        $subscription = $this->subscriptions->forOwner($owner);
        $from = $subscription?->plan;
        $to = $from?->successor;
        if (null === $subscription || null === $from || null === $to || !$subscription->isInForce()) {
            return null;
        }
        $options = [];
        foreach (self::OPTIONS as $field => $more) {
            if ($from->{$field} != $to->{$field}) {
                $options[] = ['field' => $field, 'before' => $from->{$field}, 'after' => $to->{$field}, 'better' => $more ? $to->{$field} > $from->{$field} : $to->{$field} < $from->{$field}];
            }
        }
        $interval = $subscription->interval;
        $paid = $subscription->isPaid();
        [$before, $after] = [$subscription->priceOf($from), $subscription->priceOf($to)];
        [$now, $credit, $exact] = [null, null, false];
        if ($paid && $after !== $before) {
            $preview = $this->billing->previewChange($owner, $to);
            $exact = null !== $preview;
            if ($after > $before) {
                $now = null !== $preview ? max(0, $preview) : self::estimate($before, $after, $interval, $subscription->periodEnd);
            } else {
                $credit = null !== $preview ? max(0, -$preview) : self::estimate($after, $before, $interval, $subscription->periodEnd);
            }
        }
        $discount = $paid ? $subscription->discountPercent : 0;

        return [
            'from' => $from, 'to' => $to, 'interval' => $interval, 'paid' => $paid,
            'options' => $options, 'less' => array_any($options, static fn (array $o): bool => !$o['better']),
            'before' => $before, 'after' => $after, 'discount' => $discount, 'label' => $subscription->discountLabel, 'now' => $now, 'credit' => $credit, 'exact' => $exact, 'later' => null !== $now && $now < self::SMALLEST_CHARGE, 'next' => $subscription->periodEnd,
            'terms' => self::fingerprint($from, $to, $interval, $discount),
        ];
    }

    /**
     * The confirmations the person must give for this change, by name.
     *
     * A difference charged now and one added to the next payment are not the
     * same agreement: each has its own box, so a page shown before the
     * amount crossed the limit cannot be used to agree to the other.
     *
     * @param array{paid: bool, before: int, after: int, less: bool, later: bool} $offer
     *
     * @return list<string>
     */
    public static function required(array $offer): array
    {
        return array_keys(array_filter([
            'seen' => true,
            'less' => $offer['less'],
            'pay' => $offer['paid'] && $offer['after'] > $offer['before'] && !$offer['later'],
            'later' => $offer['paid'] && $offer['after'] > $offer['before'] && $offer['later'],
            'price' => $offer['paid'] && $offer['after'] < $offer['before'],
        ]));
    }

    /**
     * Takes the plan as it is now. Everything is checked again here: the
     * page may be old, or the request written by hand.
     *
     * @param list<string> $confirmed the boxes ticked
     *
     * @return string|null a Stripe page to pay the difference, or null when done
     *
     * @throws \InvalidArgumentException|StripeException
     */
    public function update(string $owner, string $terms, array $confirmed): ?string
    {
        $offer = $this->offer($owner) ?? throw new \InvalidArgumentException('Your plan is already up to date.');
        if (!hash_equals($offer['terms'], $terms)) {
            throw new \InvalidArgumentException('The plan changed again while you were reading: look at it once more.');
        }
        if ([] !== array_diff(self::required($offer), $confirmed)) {
            throw new \InvalidArgumentException('Tick every box to confirm that you saw what changes.');
        }
        $to = $offer['to'];
        if (!$offer['paid'] || $to->stripePrice($offer['interval']) === $offer['from']->stripePrice($offer['interval'])) {
            if ($offer['paid'] && $offer['before'] !== $offer['after']) {
                throw new \InvalidArgumentException('This plan cannot be bought.');
            }
            $this->billing->moveTo($owner, $to);
            $this->answer($owner, $offer['from'], 'updated');

            return null;
        }
        $page = $this->billing->changePrice($owner, $to, substr($terms, 0, 24).'-'.substr(hash('sha256', $owner), 0, 16), $offer['later']);
        if (null === $page) {
            $this->answer($owner, $offer['from'], 'updated');
        }

        return $page;
    }

    /** Keeps the version the account has: the notice is answered, the choice stays open in Settings › Plan. */
    public function keepCurrent(string $owner): void
    {
        $from = $this->subscriptions->forOwner($owner)?->plan;
        if (null === $from?->successor) {
            throw new \InvalidArgumentException('Your plan is already up to date.');
        }
        $this->answer($owner, $from, 'kept');
        $this->audit->record('plan.kept', $owner, ['plan' => $from->name, 'version' => $from->version]);
    }

    /** A share of the difference for the days left, when Stripe cannot say. */
    public static function estimate(int $before, int $after, string $interval, ?\DateTimeImmutable $end, ?\DateTimeImmutable $now = null): int
    {
        $now ??= new \DateTimeImmutable();
        if (null === $end || $end <= $now || $after <= $before) {
            return 0;
        }
        $length = 'year' === $interval ? 365.25 * 86400 : 30.44 * 86400;

        return (int) round(($after - $before) * min(1, ($end->getTimestamp() - $now->getTimestamp()) / $length));
    }

    /** What the person saw: if it changes before they confirm, they look again. */
    public static function fingerprint(Plan $from, Plan $to, string $interval, int $discount = 0): string
    {
        $terms = [$from->id, $to->id, $to->version, $interval, $discount];
        foreach (Plan::TERMS as $field) {
            $terms[] = $to->{$field};
        }

        return hash('sha256', (string) json_encode($terms));
    }

    private function answer(string $owner, Plan $from, string $answer): void
    {
        foreach ($this->notifications->findBy(['recipient' => mb_strtolower($owner), 'kind' => Notification::PLAN, 'previous' => $from, 'answer' => '']) as $notice) {
            $notice->answer = $answer;
            $notice->answeredAt = new \DateTimeImmutable();
            $notice->readAt ??= new \DateTimeImmutable();
        }
        $this->em->flush();
    }
}
