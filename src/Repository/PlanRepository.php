<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Plan;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Plan>
 */
class PlanRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Plan::class);
    }

    public function save(Plan $entity): void
    {
        $this->getEntityManager()->persist($entity);
        $this->getEntityManager()->flush();
    }

    public function remove(Plan $entity): void
    {
        $this->getEntityManager()->remove($entity);
        $this->getEntityManager()->flush();
    }

    /**
     * @return list<Plan>
     */
    public function offered(): array
    {
        return $this->findBy(['active' => true], ['position' => 'ASC', 'monthly' => 'ASC']);
    }

    /**
     * @return list<Plan>
     */
    public function ordered(): array
    {
        return $this->findBy(['successor' => null], ['position' => 'ASC', 'monthly' => 'ASC']);
    }

    /**
     * Earlier versions still kept, newest first.
     *
     * @return list<Plan>
     */
    public function earlierVersions(Plan $plan): array
    {
        return $this->findBy(['successor' => $plan], ['version' => 'DESC']);
    }

    public function free(): ?Plan
    {
        return $this->findOneBy(['monthly' => 0, 'yearly' => 0, 'active' => true, 'successor' => null], ['position' => 'ASC']);
    }

    public function byPrice(string $price): ?Plan
    {
        // The plan as it is now first: an earlier version may share its price.
        return '' === $price ? null : $this->findOneBy(['stripeMonthly' => $price, 'successor' => null]) ?? $this->findOneBy(['stripeYearly' => $price, 'successor' => null])
            ?? $this->findOneBy(['stripeMonthly' => $price]) ?? $this->findOneBy(['stripeYearly' => $price]);
    }
}
