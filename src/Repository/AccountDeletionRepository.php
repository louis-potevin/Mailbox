<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\AccountDeletion;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AccountDeletion>
 */
class AccountDeletionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AccountDeletion::class);
    }

    public function save(AccountDeletion $entity): void
    {
        $this->getEntityManager()->persist($entity);
        $this->getEntityManager()->flush();
    }

    public function remove(AccountDeletion $entity): void
    {
        $this->getEntityManager()->remove($entity);
        $this->getEntityManager()->flush();
    }

    public function forOwner(string $owner): ?AccountDeletion
    {
        return $this->find(mb_strtolower($owner));
    }

    /**
     * @return list<AccountDeletion>
     */
    public function due(): array
    {
        return array_values($this->createQueryBuilder('d')->where('d.purgeAt <= :now')->setParameter('now', new \DateTimeImmutable())->getQuery()->getResult());
    }
}
