<?php

declare(strict_types=1);

namespace App\Twig;

use App\Billing\Plans;
use App\Entity\ConnectedAccount;
use App\Entity\Plan;
use App\Repository\ConnectedAccountRepository;
use App\Repository\InstanceSettingsRepository;
use App\Repository\UserSettingsRepository;
use App\Security\MailUser;
use App\Server\MailServerAgent;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Attribute\AsTwigFilter;
use Twig\Attribute\AsTwigFunction;

final readonly class SpaceExtension
{
    public function __construct(
        private Security $security,
        private ConnectedAccountRepository $accounts,
        private Plans $plans,
        private InstanceSettingsRepository $instance,
        private RequestStack $requests,
        private MailServerAgent $agent,
        private UserSettingsRepository $settings,
    ) {
    }

    /**
     * @return list<ConnectedAccount> the other mailboxes that can be opened
     */
    #[AsTwigFunction('spaces')]
    public function spaces(): array
    {
        $user = $this->security->getUser();
        if (!$user instanceof MailUser) {
            return [];
        }

        return \array_slice($this->accounts->spaces($user->getAddress()), 0, $this->plans->spaces($user->getAddress()));
    }

    #[AsTwigFunction('space')]
    public function space(): ?ConnectedAccount
    {
        $user = $this->security->getUser();

        return $user instanceof MailUser ? $user->space() : null;
    }

    #[AsTwigFunction('current_plan')]
    public function currentPlan(): ?Plan
    {
        $user = $this->security->getUser();

        return $user instanceof MailUser ? $this->plans->of($user->getAddress()) : null;
    }

    #[AsTwigFunction('plan_of')]
    public function planOf(string $address): ?Plan
    {
        return $this->plans->of($address);
    }

    #[AsTwigFunction('has_recovery_key')]
    public function hasRecoveryKey(string $address): bool
    {
        return null !== $this->settings->forAddress($address)->recoveryKeyAt;
    }

    #[AsTwigFunction('agent_configured')]
    public function agentConfigured(): bool
    {
        return $this->agent->isConfigured();
    }

    #[AsTwigFunction('plans_enabled')]
    public function plansEnabled(): bool
    {
        return $this->plans->enabled();
    }

    /** A price with a discount, in cents (see Plan::discounted). */
    #[AsTwigFunction('discounted')]
    public function discounted(int $cents, int $percent): int
    {
        return Plan::discounted($cents, $percent);
    }

    /** Cents, in the currency of the instance: "3 €", "2,50 €". */
    #[AsTwigFilter('price')]
    public function price(int $cents): string
    {
        $formatter = new \NumberFormatter($this->requests->getCurrentRequest()?->getLocale() ?? 'en', \NumberFormatter::CURRENCY);
        if (0 === $cents % 100) {
            $formatter->setAttribute(\NumberFormatter::FRACTION_DIGITS, 0);
        }

        return (string) $formatter->formatCurrency($cents / 100, $this->instance->current()->currency);
    }
}
