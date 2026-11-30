<?php

declare(strict_types=1);

namespace App\Security\TwoFactor;

use App\Server\SecurityNotifier;
use Scheb\TwoFactorBundle\Security\TwoFactor\Event\TwoFactorAuthenticationEvent;
use Scheb\TwoFactorBundle\Security\TwoFactor\Event\TwoFactorAuthenticationEvents;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;

/**
 * Six digits can be guessed by trying: few tries per account, whatever the
 * browser or network they come from.
 */
final readonly class AttemptLimiter
{
    public function __construct(
        #[Target('two_factor_attempt')] private RateLimiterFactoryInterface $limiter,
        private SecurityNotifier $notifier,
    ) {
    }

    #[AsEventListener(event: TwoFactorAuthenticationEvents::ATTEMPT)]
    public function onAttempt(TwoFactorAuthenticationEvent $event): void
    {
        if (!$this->limiter->create($event->getToken()->getUserIdentifier())->consume()->isAccepted()) {
            throw new CustomUserMessageAuthenticationException('Too many wrong codes. Try again in 15 minutes.');
        }
    }

    #[AsEventListener(event: TwoFactorAuthenticationEvents::FAILURE)]
    public function onFailure(TwoFactorAuthenticationEvent $event): void
    {
        $address = $event->getToken()->getUserIdentifier();
        $left = $this->limiter->create($address)->consume(0)->getRemainingTokens();
        if (0 === $left) {
            $this->notifier->alert($address, 'Wrong verification codes', 'Someone knows your password and typed several wrong verification codes. If it was not you, change your password now.');
        }
    }

    #[AsEventListener(event: TwoFactorAuthenticationEvents::COMPLETE)]
    public function onComplete(TwoFactorAuthenticationEvent $event): void
    {
        $this->limiter->create($event->getToken()->getUserIdentifier())->reset();
    }
}
