<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ReplyTemplate;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ReplyTemplate>
 */
class ReplyTemplateRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ReplyTemplate::class);
    }

    public function save(ReplyTemplate $template): void
    {
        $this->getEntityManager()->persist($template);
        $this->getEntityManager()->flush();
    }

    public function remove(ReplyTemplate $template): void
    {
        $this->getEntityManager()->remove($template);
        $this->getEntityManager()->flush();
    }

    /**
     * @return list<ReplyTemplate>
     */
    public function forOwner(string $owner): array
    {
        return $this->findBy(['owner' => mb_strtolower($owner)], ['name' => 'ASC']);
    }

    public function own(string $owner, int $id): ?ReplyTemplate
    {
        return $this->findOneBy(['id' => $id, 'owner' => mb_strtolower($owner)]);
    }
}
