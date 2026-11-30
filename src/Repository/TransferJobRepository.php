<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\TransferJob;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TransferJob>
 */
class TransferJobRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TransferJob::class);
    }

    public function save(TransferJob $entity): void
    {
        $this->getEntityManager()->persist($entity);
        $this->getEntityManager()->flush();
    }

    public function remove(TransferJob $entity): void
    {
        $this->getEntityManager()->remove($entity);
        $this->getEntityManager()->flush();
    }

    /**
     * @return list<TransferJob>
     */
    public function forOwner(string $owner): array
    {
        return $this->findBy(['owner' => mb_strtolower($owner)], ['createdAt' => 'DESC']);
    }

    /** The next one to work on, taken for this worker alone. */
    public function take(): ?TransferJob
    {
        $now = new \DateTimeImmutable();
        $em = $this->getEntityManager();
        // Those of a worker that stopped in the middle are taken again.
        $ids = $this->createQueryBuilder('j')->select('j.id')
            ->where('(j.status = :waiting AND j.nextRunAt <= :now) OR (j.status = :running AND j.lastRunAt < :stuck)')
            ->setParameter('waiting', TransferJob::WAITING)->setParameter('running', TransferJob::RUNNING)
            ->setParameter('now', $now)->setParameter('stuck', $now->modify('-10 minutes'))
            ->orderBy('j.nextRunAt', 'ASC')->setMaxResults(5)->getQuery()->getSingleColumnResult();
        foreach ($ids as $id) {
            $taken = $em->createQueryBuilder()->update(TransferJob::class, 'j')
                ->set('j.status', ':running')->set('j.lastRunAt', ':now')
                ->where('j.id = :id AND ((j.status = :waiting AND j.nextRunAt <= :now) OR (j.status = :running AND j.lastRunAt < :stuck))')
                ->setParameter('running', TransferJob::RUNNING)->setParameter('waiting', TransferJob::WAITING)
                ->setParameter('now', $now, 'datetime_immutable')->setParameter('stuck', $now->modify('-10 minutes'), 'datetime_immutable')
                ->setParameter('id', $id)->getQuery()->execute();
            if (1 === $taken) {
                $em->clear();

                return $this->find($id);
            }
        }

        return null;
    }
}
