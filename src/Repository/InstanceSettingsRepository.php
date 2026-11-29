<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\InstanceSettings;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<InstanceSettings>
 */
class InstanceSettingsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, InstanceSettings::class);
    }

    public function save(InstanceSettings $entity): void
    {
        $this->getEntityManager()->persist($entity);
        $this->getEntityManager()->flush();
    }

    public function remove(InstanceSettings $entity): void
    {
        $this->getEntityManager()->remove($entity);
        $this->getEntityManager()->flush();
    }

    public function current(): InstanceSettings
    {
        return $this->find(1) ?? new InstanceSettings();
    }
}
