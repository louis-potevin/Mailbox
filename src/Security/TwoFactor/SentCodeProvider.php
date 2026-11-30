<?php

declare(strict_types=1);

namespace App\Security\TwoFactor;

use App\Entity\TwoFactor;
use App\Security\MailUser;
use Scheb\TwoFactorBundle\Security\TwoFactor\AuthenticationContextInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\TwoFactorFormRendererInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\TwoFactorProviderInterface;

/**
 * A second step with a code sent somewhere: see the two providers.
 */
abstract readonly class SentCodeProvider implements TwoFactorProviderInterface
{
    public function __construct(
        private CodeSender $sender,
        private CodeFormRenderer $renderer,
    ) {
    }

    abstract protected function channel(): string;

    abstract protected function destination(TwoFactor $settings): ?string;

    public function beginAuthentication(AuthenticationContextInterface $context): bool
    {
        return null !== $this->target($context->getUser());
    }

    public function prepareAuthentication(object $user): void
    {
        $destination = $this->target($user);
        if (null !== $destination && $user instanceof MailUser) {
            try {
                $this->sender->send($this->channel(), 'login', $user->getAddress(), $destination);
            } catch (\InvalidArgumentException $e) {
                $this->renderer->warn($e->getMessage());
            }
        }
    }

    public function validateAuthenticationCode(object $user, string $authenticationCode): bool
    {
        $destination = $this->target($user);

        return null !== $destination && $user instanceof MailUser
            && $this->sender->verify($this->channel(), 'login', $user->getAddress(), $destination, $authenticationCode);
    }

    public function getFormRenderer(): TwoFactorFormRendererInterface
    {
        return $this->renderer;
    }

    private function target(object $user): ?string
    {
        $settings = $user instanceof MailUser ? $user->twoFactor() : null;

        return null === $settings ? null : $this->destination($settings);
    }
}
