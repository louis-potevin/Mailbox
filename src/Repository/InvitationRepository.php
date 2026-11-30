<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Invitation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Invitation>
 */
class InvitationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Invitation::class);
    }

    public function save(Invitation $entity): void
    {
        $this->getEntityManager()->persist($entity);
        $this->getEntityManager()->flush();
    }

    public function remove(Invitation $entity): void
    {
        $this->getEntityManager()->remove($entity);
        $this->getEntityManager()->flush();
    }

    public function usable(string $code): ?Invitation
    {
        $invitation = '' === $code ? null : $this->findOneBy(['digest' => hash('sha256', $code)]);

        return true === $invitation?->isUsable() ? $invitation : null;
    }

    /**
     * @return list<Invitation>
     */
    public function pending(): array
    {
        return array_values(array_filter($this->findBy(['usedBy' => null], ['expiresAt' => 'DESC']), static fn (Invitation $i): bool => $i->isUsable()));
    }

    /**
     * @return list<Invitation> the last ones that made an account
     */
    public function used(): array
    {
        return array_values($this->createQueryBuilder('i')->where('i.usedBy IS NOT NULL')->orderBy('i.expiresAt', 'DESC')->setMaxResults(20)->getQuery()->getResult());
    }
}
