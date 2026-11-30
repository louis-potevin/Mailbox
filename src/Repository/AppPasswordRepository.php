<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\AppPassword;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AppPassword>
 */
class AppPasswordRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AppPassword::class);
    }

    public function save(AppPassword $entity): void
    {
        $this->getEntityManager()->persist($entity);
        $this->getEntityManager()->flush();
    }

    public function remove(AppPassword $entity): void
    {
        $this->getEntityManager()->remove($entity);
        $this->getEntityManager()->flush();
    }

    /**
     * @return list<AppPassword>
     */
    public function forOwner(string $owner): array
    {
        return $this->findBy(['owner' => mb_strtolower($owner)], ['createdAt' => 'DESC']);
    }
}
