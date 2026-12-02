<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\AdventGift;
use App\Entity\Plan;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<AdventGift> */
final class AdventGiftRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AdventGift::class);
    }

    /** @return array<int, AdventGift> by day */
    public function of(Plan $plan): array
    {
        $gifts = [];
        foreach ($this->findBy(['plan' => $plan->family()]) as $gift) {
            $gifts[$gift->day] = $gift;
        }
        ksort($gifts);

        return $gifts;
    }

    public function door(Plan $plan, int $day): ?AdventGift
    {
        return $this->findOneBy(['plan' => $plan->family(), 'day' => $day]);
    }

    /**
     * The calendar of a plan, all at once.
     *
     * @param array<int, AdventGift> $gifts by day
     */
    public function replace(Plan $plan, array $gifts): void
    {
        $em = $this->getEntityManager();
        foreach ($this->findBy(['plan' => $plan]) as $old) {
            $em->remove($old);
        }
        $em->flush();
        foreach ($gifts as $gift) {
            $em->persist($gift);
        }
        $em->flush();
    }
}
