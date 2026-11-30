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
        return $this->findBy([], ['position' => 'ASC', 'monthly' => 'ASC']);
    }

    public function free(): ?Plan
    {
        return $this->findOneBy(['monthly' => 0, 'yearly' => 0, 'active' => true], ['position' => 'ASC']);
    }

    public function byPrice(string $price): ?Plan
    {
        return '' === $price ? null : $this->findOneBy(['stripeMonthly' => $price]) ?? $this->findOneBy(['stripeYearly' => $price]);
    }
}
