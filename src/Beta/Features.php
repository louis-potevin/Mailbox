<?php

declare(strict_types=1);

namespace App\Beta;

use App\Billing\Plans;
use App\Repository\InstanceSettingsRepository;
use App\Repository\UserSettingsRepository;

/**
 * Which experimental tools an account can use: the administration allows
 * them, the plan includes them, the user turns them on.
 */
final readonly class Features
{
    public function __construct(
        private InstanceSettingsRepository $instance,
        private UserSettingsRepository $settings,
        private Plans $plans,
    ) {
    }

    /**
     * @return list<Feature> what the administration offers
     */
    public function offered(): array
    {
        return array_values(array_filter(Feature::cases(), fn (Feature $f): bool => 'off' !== $this->state($f)));
    }

    public function included(string $address): bool
    {
        return $this->plans->beta($address);
    }

    public function isOn(Feature $feature, string $address): bool
    {
        $state = $this->state($feature);
        if ('off' === $state || !$this->included($address)) {
            return false;
        }

        return $this->settings->forAddress($address)->beta[$feature->value] ?? 'on' === $state;
    }

    private function state(Feature $feature): string
    {
        return $this->instance->current()->beta[$feature->value] ?? 'opt-in';
    }
}
