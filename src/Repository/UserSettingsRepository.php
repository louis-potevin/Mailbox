<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\UserSettings;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<UserSettings>
 */
final class UserSettingsRepository extends ServiceEntityRepository
{
    public function __construct(
        ManagerRegistry $registry,
        private readonly InstanceSettingsRepository $instance,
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

    public function defaults(string $address = 'anonymous'): UserSettings
    {
        $settings = new UserSettings($address);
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
