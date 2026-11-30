<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\WebSession;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<WebSession>
 */
class WebSessionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WebSession::class);
    }

    public function save(WebSession $entity): void
    {
        $this->getEntityManager()->persist($entity);
        $this->getEntityManager()->flush();
    }

    public function remove(WebSession $entity): void
    {
        $this->getEntityManager()->remove($entity);
        $this->getEntityManager()->flush();
    }

    public function open(string $id): ?WebSession
    {
        $session = $this->find(hash('sha256', $id));

        return null !== $session && $session->isOpen() ? $session : null;
    }

    /**
     * Open sessions used in the last month, the latest first.
     *
     * @return list<WebSession>
     */
    public function forOwner(string $owner): array
    {
        return array_values($this->createQueryBuilder('s')
            ->where('s.owner = :owner AND s.endedAt IS NULL AND s.seenAt > :limit')
            ->setParameter('owner', mb_strtolower($owner))
            ->setParameter('limit', new \DateTimeImmutable('-30 days'))
            ->orderBy('s.seenAt', 'DESC')
            ->getQuery()->getResult());
    }

    /** Whether the account was ever used from this browser or this place. */
    public function knows(WebSession $new): bool
    {
        $seen = $this->createQueryBuilder('s')
            ->select('COUNT(s.id) AS total, SUM(CASE WHEN s.ip = :ip OR s.userAgent = :ua THEN 1 ELSE 0 END) AS same')
            ->where('s.owner = :owner AND s.id <> :id')
            ->setParameter('owner', $new->owner)->setParameter('id', $new->id)
            ->setParameter('ip', $new->ip)->setParameter('ua', $new->userAgent)
            ->getQuery()->getSingleResult();

        // The very first sign-in is not "new": there is nothing to compare to.
        return 0 === (int) $seen['total'] || (int) $seen['same'] > 0;
    }

    public function endAll(string $owner, ?string $exceptId = null): int
    {
        return (int) $this->createQueryBuilder('s')->update()
            ->set('s.endedAt', ':now')->setParameter('now', new \DateTimeImmutable(), 'datetime_immutable')
            ->where('s.owner = :owner AND s.endedAt IS NULL AND s.id <> :except')
            ->setParameter('owner', mb_strtolower($owner))->setParameter('except', null === $exceptId ? '' : hash('sha256', $exceptId))
            ->getQuery()->execute();
    }

    public function purge(): void
    {
        $this->createQueryBuilder('s')->delete()->where('s.seenAt < :limit')->setParameter('limit', new \DateTimeImmutable('-90 days'))->getQuery()->execute();
    }
}
