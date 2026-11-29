<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\BlockedSender;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<BlockedSender>
 */
class BlockedSenderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BlockedSender::class);
    }

    public function save(BlockedSender $entity): void
    {
        $this->getEntityManager()->persist($entity);
        $this->getEntityManager()->flush();
    }

    public function remove(BlockedSender $entity): void
    {
        $this->getEntityManager()->remove($entity);
        $this->getEntityManager()->flush();
    }

    /**
     * @param string|null $owner null for the instance-wide list
     *
     * @return list<BlockedSender>
     */
    public function forOwner(?string $owner): array
    {
        return $this->findBy(['owner' => null === $owner ? null : mb_strtolower($owner)], ['pattern' => 'ASC']);
    }
}
