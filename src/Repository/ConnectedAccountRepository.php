<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ConnectedAccount;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ConnectedAccount>
 */
class ConnectedAccountRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ConnectedAccount::class);
    }

    public function save(ConnectedAccount $entity): void
    {
        $this->getEntityManager()->persist($entity);
        $this->getEntityManager()->flush();
    }

    public function remove(ConnectedAccount $entity): void
    {
        $this->getEntityManager()->remove($entity);
        $this->getEntityManager()->flush();
    }

    /**
     * @return list<ConnectedAccount>
     */
    public function spaces(string $owner): array
    {
        return $this->findBy(['owner' => mb_strtolower($owner), 'mode' => ConnectedAccount::SPACE], ['position' => 'ASC', 'createdAt' => 'ASC']);
    }

    /**
     * @return list<ConnectedAccount>
     */
    public function forOwner(string $owner): array
    {
        return $this->findBy(['owner' => mb_strtolower($owner)], ['createdAt' => 'ASC']);
    }

    public function own(string $owner, string $id): ?ConnectedAccount
    {
        return $this->findOneBy(['owner' => mb_strtolower($owner), 'id' => $id]);
    }
}
