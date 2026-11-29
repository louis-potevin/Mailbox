<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Label;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Label>
 */
class LabelRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Label::class);
    }

    public function save(Label $entity): void
    {
        $this->getEntityManager()->persist($entity);
        $this->getEntityManager()->flush();
    }

    public function remove(Label $entity): void
    {
        $this->getEntityManager()->remove($entity);
        $this->getEntityManager()->flush();
    }

    /**
     * @return list<Label>
     */
    public function forOwner(string $owner): array
    {
        return $this->findBy(['owner' => mb_strtolower($owner)], ['position' => 'ASC', 'name' => 'ASC']);
    }

    /**
     * @return array<string, Label> by IMAP keyword
     */
    public function byKeyword(string $owner): array
    {
        $map = [];
        foreach ($this->forOwner($owner) as $label) {
            $map[$label->keyword] = $label;
        }

        return $map;
    }

    public function findByName(string $owner, string $name): ?Label
    {
        foreach ($this->forOwner($owner) as $label) {
            if (0 === strcasecmp($label->name, trim($name))) {
                return $label;
            }
        }

        return null;
    }
}
