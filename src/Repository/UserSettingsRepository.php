<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\UserSettings;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * @extends ServiceEntityRepository<UserSettings>
 */
final class UserSettingsRepository extends ServiceEntityRepository
{
    public function __construct(
        ManagerRegistry $registry,
        private readonly InstanceSettingsRepository $instance,
        private RequestStack $requests,
    ) {
        parent::__construct($registry, UserSettings::class);
    }

    /**
     * The saved settings, or defaults (not persisted) for a new user: the
     * instance's default themes, chosen by its administrators.
     */
    public function forAddress(string $address): UserSettings
    {
        return $this->find(mb_strtolower($address)) ?? $this->defaults($address);
    }

    public const string MODE_COOKIE = 'mailbox_mode';

    public function defaults(string $address = 'anonymous'): UserSettings
    {
        $settings = new UserSettings($address);
        $mode = (string) $this->requests->getMainRequest()?->cookies->get(self::MODE_COOKIE);
        if ('anonymous' === $address && \in_array($mode, ['light', 'dark'], true)) {
            $settings->setColorMode($mode);
        }
        $instance = $this->instance->current();
        $settings->setLightTheme($instance->defaultLightTheme);
        $settings->setDarkTheme($instance->defaultDarkTheme);

        return $settings;
    }

    public function save(UserSettings $settings): void
    {
        $this->getEntityManager()->persist($settings);
        $this->getEntityManager()->flush();
    }
}
