<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Snooze;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Snooze>
 */
class SnoozeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Snooze::class);
    }

    public function save(Snooze $entity): void
    {
        $this->getEntityManager()->persist($entity);
        $this->getEntityManager()->flush();
    }

    public function remove(Snooze $entity): void
    {
        $this->getEntityManager()->remove($entity);
        $this->getEntityManager()->flush();
    }

    /**
     * @return list<Snooze>
     */
    public function due(string $owner): array
    {
        return array_values($this->createQueryBuilder('s')->where('s.owner = :owner AND s.until <= :now')->setParameter('owner', $owner)->setParameter('now', new \DateTimeImmutable(), 'datetime_immutable')->setMaxResults(200)->getQuery()->getResult());
    }

    /**
     * @param list<int> $uids
     */
    public function add(string $owner, array $uids, \DateTimeImmutable $until): void
    {
        foreach ($uids as $uid) {
            $this->getEntityManager()->persist(new Snooze($owner, $uid, $until));
        }
        $this->getEntityManager()->flush();
    }

    /**
     * @param list<Snooze> $entities
     */
    public function forget(array $entities): void
    {
        foreach ($entities as $entity) {
            $this->getEntityManager()->remove($entity);
        }
        $this->getEntityManager()->flush();
    }

    /**
     * @return array<int, \DateTimeImmutable>
     */
    public function untilByUid(string $owner): array
    {
        $until = [];
        foreach ($this->findBy(['owner' => $owner]) as $snooze) {
            $until[$snooze->uid] = $snooze->until;
        }

        return $until;
    }
}
