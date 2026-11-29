<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\CustomTheme;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CustomTheme>
 */
final class CustomThemeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CustomTheme::class);
    }

    /**
     * Themes a user may use: their own, the shared ones and the instance's.
     *
     * @return list<CustomTheme>
     */
    public function availableTo(string $address): array
    {
        return $this->createQueryBuilder('t')
            ->where('t.owner = :address OR t.shared = true OR t.owner IS NULL')
            ->setParameter('address', mb_strtolower($address))
            ->orderBy('t.name')
            ->getQuery()
            ->getResult();
    }

    public function save(CustomTheme $theme): void
    {
        $this->getEntityManager()->persist($theme);
        $this->getEntityManager()->flush();
    }

    public function remove(CustomTheme $theme): void
    {
        $this->getEntityManager()->remove($theme);
        $this->getEntityManager()->flush();
    }
}
