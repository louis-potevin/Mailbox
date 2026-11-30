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
        $this->createQueryBuilder('e')->delete()->where('e.at < :limit')->setParameter('limit', new \DateTimeImmutable('-1 year'))->getQuery()->execute();
    }

    public function remove(AuditEntry $entity): void
    {
        $this->getEntityManager()->remove($entity);
        $this->getEntityManager()->flush();
    }

    /**
     * @return list<AuditEntry>
     */
    public function recent(int $limit = 100, string $search = '', ?\DateTimeImmutable $day = null, int $offset = 0): array
    {
        $qb = $this->createQueryBuilder('a')->orderBy('a.at', 'DESC')->addOrderBy('a.id', 'DESC')->setMaxResults($limit)->setFirstResult($offset);
        if (null !== $day) {
            $qb->andWhere('a.at >= :day AND a.at < :next')->setParameter('day', $day, 'datetime_immutable')->setParameter('next', $day->modify('+1 day'), 'datetime_immutable');
        }
        if ('' !== trim($search)) {
            $qb->andWhere('a.actor LIKE :q OR a.action LIKE :q OR a.target LIKE :q')->setParameter('q', '%'.addcslashes(trim($search), '%_').'%');
        }

        return $qb->getQuery()->getResult();
    }
}
