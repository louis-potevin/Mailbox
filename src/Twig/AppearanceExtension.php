<?php

declare(strict_types=1);

namespace App\Twig;

use App\Entity\UserSettings;
use App\Repository\UserSettingsRepository;
use App\Security\MailUser;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Gives templates the appearance settings of the current user.
 */
final class AppearanceExtension extends AbstractExtension
{
    private ?UserSettings $settings = null;

    public function __construct(
        private readonly Security $security,
        private readonly UserSettingsRepository $repository,
    ) {
    }

    public function getFunctions(): array
    {
        return [new TwigFunction('user_settings', $this->settings(...))];
    }

    public function settings(): UserSettings
    {
        if (null === $this->settings) {
            $user = $this->security->getUser();
            $this->settings = $user instanceof MailUser
                ? $this->repository->forAddress($user->getAddress())
                : new UserSettings('anonymous');
        }

        return $this->settings;
    }
}
