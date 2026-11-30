<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\TwoFactor;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TwoFactor>
 */
class TwoFactorRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TwoFactor::class);
    }

    public function save(TwoFactor $entity): void
    {
        $this->getEntityManager()->persist($entity);
        $this->getEntityManager()->flush();
    }

    public function remove(TwoFactor $entity): void
    {
        $this->getEntityManager()->remove($entity);
        $this->getEntityManager()->flush();
    }

    public function forOwner(string $owner): ?TwoFactor
    {
        return $this->find(mb_strtolower($owner));
    }

    public function forOwnerOrNew(string $owner): TwoFactor
    {
        return $this->forOwner($owner) ?? new TwoFactor($owner);
    }
}
