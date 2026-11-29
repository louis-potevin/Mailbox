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
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserSettings::class);
    }

    /**
     * The saved settings, or defaults (not persisted) for a new user.
     */
    public function forAddress(string $address): UserSettings
    {
        return $this->find(mb_strtolower($address)) ?? new UserSettings($address);
    }

    public function save(UserSettings $settings): void
    {
        $this->getEntityManager()->persist($settings);
        $this->getEntityManager()->flush();
    }
}
