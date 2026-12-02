<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\SiteEvent;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<SiteEvent> */
final class SiteEventRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SiteEvent::class);
    }

    public function save(SiteEvent $event): void
    {
        $this->getEntityManager()->persist($event);
        $this->getEntityManager()->flush();
    }

    public function remove(SiteEvent $event): void
    {
        $this->getEntityManager()->remove($event);
        $this->getEntityManager()->flush();
    }

    /** The event of today; when two overlap, the one that began last (Black Friday within Christmas). */
    public function current(\DateTimeImmutable $now): ?SiteEvent
    {
        $today = new \DateTimeImmutable($now->format('Y-m-d'));

        return $this->createQueryBuilder('e')
            ->where('e.starts <= :today AND e.ends >= :today')->setParameter('today', $today, 'date_immutable')
            ->orderBy('e.starts', 'DESC')->addOrderBy('e.id', 'DESC')
            ->setMaxResults(1)->getQuery()->getOneOrNullResult();
    }

    /** @return list<SiteEvent> the coming and running ones first, then the past */
    public function listed(\DateTimeImmutable $now): array
    {
        $all = $this->findBy([], ['starts' => 'ASC']);
        $today = $now->format('Y-m-d');
        usort($all, static fn (SiteEvent $a, SiteEvent $b): int => [$a->ends->format('Y-m-d') < $today, $a->starts] <=> [$b->ends->format('Y-m-d') < $today, $b->starts]);

        return $all;
    }
}
