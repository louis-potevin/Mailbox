<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\FollowUp;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<FollowUp>
 */
final class FollowUpRepository extends ServiceEntityRepository
{
    public const int PER_OWNER = 200;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, FollowUp::class);
    }

    public function add(string $owner, string $messageId, \DateTimeImmutable $due): void
    {
        if ($this->count(['owner' => $owner]) >= self::PER_OWNER) {
            return;
        }
        $this->getEntityManager()->persist(new FollowUp($owner, $messageId, $due));
        $this->getEntityManager()->flush();
    }

    /**
     * @return list<FollowUp>
     */
    public function due(string $owner): array
    {
        return array_values($this->createQueryBuilder('f')->where('f.owner = :owner AND f.due <= :now')->setParameter('owner', $owner)->setParameter('now', new \DateTimeImmutable(), 'datetime_immutable')->setMaxResults(50)->getQuery()->getResult());
    }

    /**
     * @param list<FollowUp> $entities
     */
    public function forget(array $entities): void
    {
        foreach ($entities as $entity) {
            $this->getEntityManager()->remove($entity);
        }
        $this->getEntityManager()->flush();
    }

    public function forOwner(string $owner): int
    {
        return $this->count(['owner' => $owner]);
    }
}
