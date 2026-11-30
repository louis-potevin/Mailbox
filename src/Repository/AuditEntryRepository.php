<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\AuditEntry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AuditEntry>
 */
class AuditEntryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AuditEntry::class);
    }

    public function save(AuditEntry $entity): void
    {
        $this->getEntityManager()->persist($entity);
        $this->getEntityManager()->flush();
    }

    /** Kept a year, as the privacy policy says. */
    public function purge(): void
    {
        $this->createQueryBuilder('e')->delete()->where('e.createdAt < :limit')->setParameter('limit', new \DateTimeImmutable('-1 year'))->getQuery()->execute();
    }

    public function remove(AuditEntry $entity): void
    {
        $this->getEntityManager()->remove($entity);
        $this->getEntityManager()->flush();
    }

    /**
     * @return list<AuditEntry>
     */
    public function recent(int $limit = 100, string $search = ''): array
    {
        $qb = $this->createQueryBuilder('a')->orderBy('a.at', 'DESC')->setMaxResults($limit);
        if ('' !== trim($search)) {
            $qb->where('a.actor LIKE :q OR a.action LIKE :q OR a.target LIKE :q')->setParameter('q', '%'.addcslashes(trim($search), '%_').'%');
        }

        return $qb->getQuery()->getResult();
    }
}
