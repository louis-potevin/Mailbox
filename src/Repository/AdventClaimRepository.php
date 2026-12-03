<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\AdventClaim;
use App\Entity\Plan;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<AdventClaim> */
final class AdventClaimRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AdventClaim::class);
    }

    public function save(AdventClaim $claim): void
    {
        $this->getEntityManager()->persist($claim);
        $this->getEntityManager()->flush();
    }

    public function remove(AdventClaim $claim): void
    {
        $this->getEntityManager()->remove($claim);
        $this->getEntityManager()->flush();
    }

    /** @return array<int, AdventClaim> the doors opened this year, by day */
    public function opened(string $owner, int $year): array
    {
        $claims = [];
        foreach ($this->findBy(['owner' => mb_strtolower($owner), 'year' => $year]) as $claim) {
            $claims[$claim->day] = $claim;
        }

        return $claims;
    }

    /** What the gifts of a kind add up to, every year counted: addresses, filters, MB. */
    public function total(string $owner, string $kind): int
    {
        return (int) $this->createQueryBuilder('c')->select('COALESCE(SUM(c.amount), 0)')
            ->where('c.owner = :owner AND c.kind = :kind')
            ->setParameter('owner', mb_strtolower($owner))->setParameter('kind', $kind)
            ->getQuery()->getSingleScalarResult();
    }

    /** The best plan tried right now, if any. */
    public function trial(string $owner, \DateTimeImmutable $now): ?Plan
    {
        return $this->trialClaim($owner, $now)?->target?->family();
    }

    /** The trial of the best plan running now, to say until when. */
    public function trialClaim(string $owner, \DateTimeImmutable $now): ?AdventClaim
    {
        $best = null;
        foreach ($this->findBy(['owner' => mb_strtolower($owner), 'kind' => 'trial']) as $claim) {
            $plan = $claim->target?->family();
            if (null !== $plan && null !== $claim->until && $claim->until > $now && $plan->monthly > ($best?->target?->family()->monthly ?? -1)) {
                $best = $claim;
            }
        }

        return $best;
    }

    /** The largest discount not used yet, still valid, for this plan. */
    public function discount(string $owner, Plan $plan, \DateTimeImmutable $now): ?AdventClaim
    {
        $best = null;
        foreach ($this->findBy(['owner' => mb_strtolower($owner), 'kind' => 'discount', 'used' => false]) as $claim) {
            if ($claim->target?->family() === $plan->family() && null !== $claim->until && $claim->until > $now && $claim->amount > ($best->amount ?? 0)) {
                $best = $claim;
            }
        }

        return $best;
    }
}
