<?php

declare(strict_types=1);

namespace App\Billing;

use App\Entity\ConnectedAccount;
use App\Entity\Plan;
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

    public function spaces(string $owner): int
    {
        return $this->enabled() ? $this->of($owner)->spaces ?? 0 : self::SPACES_WITHOUT_PLANS;
    }

    /** How many other mailboxes may keep sending their messages here. */
    public function transfers(string $owner): int
    {
        return $this->enabled() ? $this->of($owner)->transfers ?? 0 : self::SPACES_WITHOUT_PLANS;
    }

    public function receiveMinutes(string $owner): int
    {
        return $this->of($owner)->receiveMinutes ?? 2;
    }

    public function aliases(string $owner): int
    {
        return $this->enabled() ? $this->of($owner)->aliases ?? 0 : 50;
    }

    public function filters(string $owner): int
    {
        return $this->enabled() ? $this->of($owner)->filters ?? 0 : 1000;
    }

    public function beta(string $owner): bool
    {
        return !$this->enabled() || true === $this->of($owner)?->beta;
    }

    /**
     * Requests of programs, in each window.
     *
     * @return array{minute: int, hour: int, day: int, month: int}
     */
    public function apiRates(string $owner): array
    {
        $settings = $this->instance->current();
        $plan = $this->of($owner);

        return [
            'minute' => $settings->apiPerMinute,
            'hour' => $plan->apiPerHour ?? $settings->apiPerHour,
            'day' => $plan->apiPerDay ?? $settings->apiPerDay,
            'month' => $plan->apiPerMonth ?? $settings->apiPerMonth,
        ];
    }

    public function api(string $owner): bool
    {
        return !$this->enabled() || true === $this->of($owner)?->api;
    }

    /** Messages an account may send per hour. */
    public function sendPerHour(string $owner): int
    {
        return $this->of($owner)->sendPerHour ?? 100;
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
