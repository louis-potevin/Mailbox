<?php

declare(strict_types=1);

namespace App\Twig;

use App\Entity\UserSettings;
use App\Repository\UserSettingsRepository;
use App\Security\ContentSecurityPolicy;
use App\Security\MailUser;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Attribute\AsTwigFunction;

/**
 * Gives templates the appearance settings of the current user.
 */
final class AppearanceExtension
{
    private ?UserSettings $settings = null;

    public function __construct(
        private readonly Security $security,
        private readonly UserSettingsRepository $repository,
        private readonly ContentSecurityPolicy $csp,
    ) {
    }

    #[AsTwigFunction('csp_nonce')]
    public function nonce(): string
    {
        return $this->csp->nonce();
    }

    #[AsTwigFunction('user_settings')]
    public function settings(): UserSettings
    {
        if (null === $this->settings) {
            $user = $this->security->getUser();
            $this->settings = $user instanceof MailUser
                ? $this->repository->forAddress($user->getAddress())
                : $this->repository->defaults();
        }

        return $this->settings;
    }
}
