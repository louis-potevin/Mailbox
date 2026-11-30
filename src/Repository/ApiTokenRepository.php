<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ApiToken;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ApiToken>
 */
class ApiTokenRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ApiToken::class);
    }

    public function save(ApiToken $entity): void
    {
        $this->getEntityManager()->persist($entity);
        $this->getEntityManager()->flush();
    }

    public function remove(ApiToken $entity): void
    {
        $this->getEntityManager()->remove($entity);
        $this->getEntityManager()->flush();
    }

    public function byToken(#[\SensitiveParameter] string $token): ?ApiToken
    {
        return $this->findOneBy(['digest' => hash('sha256', $token)]);
    }

    /**
     * @return list<ApiToken>
     */
    public function forOwner(string $owner): array
    {
        return $this->findBy(['owner' => mb_strtolower($owner)], ['createdAt' => 'DESC']);
    }

    /**
     * Access that cannot be used or renewed any more.
     *
     * @return list<ApiToken>
     */
    public function dead(): array
    {
        return array_values($this->createQueryBuilder('t')
            ->where('(t.clientId IS NULL AND t.expiresAt < :limit) OR (t.clientId IS NOT NULL AND t.refreshExpiresAt < :limit)')
            ->setParameter('limit', new \DateTimeImmutable('-7 days'))->getQuery()->getResult());
    }
}
