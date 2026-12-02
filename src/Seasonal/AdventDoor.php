<?php

declare(strict_types=1);

namespace App\Seasonal;

use App\Billing\Billing;
use App\Billing\Plans;
use App\Billing\StripeException;
use App\Entity\AdventClaim;
use App\Repository\AdventClaimRepository;
use App\Repository\AdventGiftRepository;
use App\Repository\InstanceSettingsRepository;
use App\Repository\SubscriptionRepository;
use App\Server\AuditLog;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

/**
 * Opens a door of the Advent calendar for an account: on its day, once, with
 * the gift of the account's plan at that moment.
 */
final readonly class AdventDoor
{
    public function __construct(
        private InstanceSettingsRepository $instance,
        private Plans $plans,
        private AdventGiftRepository $gifts,
        private AdventClaimRepository $claims,
        private SubscriptionRepository $subscriptions,
        private Billing $billing,
        private AuditLog $audit,
    ) {
    }

    /** Whether the calendar is open today. */
    public function isOpen(\DateTimeImmutable $now): bool
    {
        return $this->instance->current()->adventEnabled && $this->plans->enabled() && null !== Advent::day($now);
    }

    /**
     * @throws AdventRefused with the reason, for the person
     */
    public function open(string $owner, int $day, \DateTimeImmutable $now): AdventClaim
    {
        $owner = mb_strtolower($owner);
        $today = Advent::day($now);
        $year = Advent::year($now);
        if (!$this->isOpen($now)) {
            throw new AdventRefused('The calendar is closed.');
        }
        if ($day !== $today) {
            throw new AdventRefused($day > $today ? 'This door opens on its day, not before.' : 'This door can no longer be opened: each one opens on its day only.');
        }
        $plan = $this->plans->of($owner) ?? throw new AdventRefused('Nothing behind this door.');
        $gift = $this->gifts->door($plan, $day) ?? throw new AdventRefused('Nothing behind this door.');
        if (isset($this->claims->opened($owner, $year)[$day])) {
            throw new AdventRefused('This door is already open.');
        }
        $claim = new AdventClaim($owner, $year, $day);
        [$claim->kind, $claim->amount, $claim->target] = [$gift->kind, $gift->amount, $gift->target];
        $subscription = $this->subscriptions->forOwner($owner);
        $paying = true === $subscription?->isPaid() && $subscription->isInForce();
        switch ($gift->kind) {
            case 'trial':
                if (null === $gift->target || !Advent::better($gift->target, $plan)) {
                    throw new AdventRefused('Nothing behind this door.');
                }
                $claim->until = $now->modify('+'.$gift->amount.' days');
                break;
            case 'discount':
                if (null === $gift->target || !Advent::better($gift->target, $plan)) {
                    throw new AdventRefused('Nothing behind this door.');
                }
                $claim->until = Advent::discountEnd($year);
                break;
            case 'days':
                if ($paying && null !== $subscription) {
                    // The price of the days, at what this account pays for its period.
                    $price = $subscription->priceOf($subscription->plan ?? $plan);
                    $claim->credit = intdiv($price * ('year' === $subscription->interval ? 1 : 12) * $gift->amount, 365);
                } elseif (null !== $subscription && 'given' === $subscription->status && null !== $subscription->periodEnd) {
                    $claim->extended = $subscription->periodEnd->modify('+'.$gift->amount.' days');
                }
                break;
        }
        try {
            $this->claims->save($claim);
        } catch (UniqueConstraintViolationException) {
            throw new AdventRefused('This door is already open.');
        }
        try {
            if ($claim->credit > 0) {
                $this->billing->credit($owner, $claim->credit, 'advent-'.$owner.'-'.$year.'-'.$day);
            }
        } catch (StripeException) {
            $this->claims->remove($claim);
            throw new AdventRefused('The payment service did not answer: try again in a moment.');
        }
        if (null !== $claim->extended && null !== $subscription) {
            $subscription->periodEnd = $claim->extended;
            $this->subscriptions->save($subscription);
        }
        if ('storage' === $claim->kind) {
            $this->billing->refreshQuota($owner);
        }
        $this->audit->record('advent.open', $owner, ['day' => $day, 'kind' => $claim->kind, 'amount' => $claim->amount, 'credit' => $claim->credit]);

        return $claim;
    }
}
