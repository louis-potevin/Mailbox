<?php

declare(strict_types=1);

namespace App\Billing;

use App\Entity\ConnectedAccount;
use App\Entity\Plan;
use App\Repository\AdventClaimRepository;
use App\Repository\ConnectedAccountRepository;
use App\Repository\InstanceSettingsRepository;
use App\Repository\PlanRepository;
use App\Repository\SubscriptionRepository;

/**
 * What an account may do. An instance without plans (a family, a company)
 * limits nothing but the number of mailboxes.
 */
final class Plans
{
    private const int SPACES_WITHOUT_PLANS = 20;

    public function __construct(
        private readonly PlanRepository $plans,
        private readonly SubscriptionRepository $subscriptions,
        private readonly ConnectedAccountRepository $accounts,
        private readonly InstanceSettingsRepository $instance,
        private readonly AdventClaimRepository $claims,
    ) {
    }

    public function enabled(): bool
    {
        return $this->instance->current()->plansEnabled;
    }

    /** The plan in force; null when there are none. */
    public function of(string $owner): ?Plan
    {
        if (!$this->enabled()) {
            return null;
        }
        $subscription = $this->subscriptions->forOwner($owner);

        return (true === $subscription?->isInForce() ? $subscription->plan : null) ?? $this->plans->free();
    }

    /**
     * The plan whose options apply: the plan in force, or a better one tried
     * thanks to the Advent calendar (its options, not its storage).
     */
    public function limits(string $owner): ?Plan
    {
        $plan = $this->of($owner);
        $trial = null === $plan ? null : $this->claims->trial($owner, new \DateTimeImmutable());

        return null !== $trial && $trial->monthly > $plan->monthly ? $trial : $plan;
    }

    public function spaces(string $owner): int
    {
        return $this->enabled() ? $this->limits($owner)->spaces ?? 0 : self::SPACES_WITHOUT_PLANS;
    }

    /** How many other mailboxes may keep sending their messages here. */
    public function transfers(string $owner): int
    {
        return $this->enabled() ? $this->limits($owner)->transfers ?? 0 : self::SPACES_WITHOUT_PLANS;
    }

    public function receiveMinutes(string $owner): int
    {
        return $this->limits($owner)->receiveMinutes ?? 2;
    }

    public function aliases(string $owner): int
    {
        return $this->enabled() ? ($this->limits($owner)->aliases ?? 0) + $this->claims->total($owner, 'aliases') : 50;
    }

    public function filters(string $owner): int
    {
        return $this->enabled() ? ($this->limits($owner)->filters ?? 0) + $this->claims->total($owner, 'filters') : 1000;
    }

    public function beta(string $owner): bool
    {
        return !$this->enabled() || true === $this->limits($owner)?->beta;
    }

    /**
     * Requests of programs, in each window.
     *
     * @return array{minute: int, hour: int, day: int, month: int}
     */
    public function apiRates(string $owner): array
    {
        $settings = $this->instance->current();
        $plan = $this->limits($owner);

        return [
            'minute' => $settings->apiPerMinute,
            'hour' => $plan->apiPerHour ?? $settings->apiPerHour,
            'day' => $plan->apiPerDay ?? $settings->apiPerDay,
            'month' => $plan->apiPerMonth ?? $settings->apiPerMonth,
        ];
    }

    public function api(string $owner): bool
    {
        return !$this->enabled() || true === $this->limits($owner)?->api;
    }

    /** Messages an account may send per hour. */
    public function sendPerHour(string $owner): int
    {
        return $this->limits($owner)->sendPerHour ?? 100;
    }

    /** Storage of a new account, in MB. */
    public function firstQuota(): int
    {
        return ($this->enabled() ? $this->plans->free()?->quotaMb : null) ?? $this->instance->current()->defaultQuotaMb;
    }

    /** The oldest mailboxes stay open when a plan ends; the others wait. */
    public function allowsSpace(string $owner, ConnectedAccount $account): bool
    {
        $open = \array_slice($this->accounts->spaces($owner), 0, $this->spaces($owner));

        return array_any($open, static fn (ConnectedAccount $a): bool => $a->id === $account->id);
    }
}
