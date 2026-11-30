<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ScheduledMessage;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ScheduledMessage>
 */
class ScheduledMessageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ScheduledMessage::class);
    }

    public function save(ScheduledMessage $entity): void
    {
        $this->getEntityManager()->persist($entity);
        $this->getEntityManager()->flush();
    }

    public function remove(ScheduledMessage $entity): void
    {
        $this->getEntityManager()->remove($entity);
        $this->getEntityManager()->flush();
    }

    /**
     * @return list<ScheduledMessage>
     */
    public function forOwner(string $owner): array
    {
        return $this->findBy(['owner' => mb_strtolower($owner)], ['sendAt' => 'ASC']);
    }

    public function own(string $owner, string $id): ?ScheduledMessage
    {
        return $this->findOneBy(['owner' => mb_strtolower($owner), 'id' => $id]);
    }

    /** Takes one, for one worker alone: never sent twice. */
    public function take(): ?ScheduledMessage
    {
        // A worker that stopped while sending: it may have left, so it is not sent again.
        $this->getEntityManager()->createQueryBuilder()->update(ScheduledMessage::class, 'm')->set('m.status', ':failed')->set('m.error', ':error')
            ->where('m.status = :sending AND m.sendAt < :stuck')->setParameter('failed', ScheduledMessage::FAILED)->setParameter('sending', ScheduledMessage::SENDING)
            ->setParameter('error', 'It may have left: look in Sent before sending it again.')->setParameter('stuck', new \DateTimeImmutable('-15 minutes'), 'datetime_immutable')->getQuery()->execute();
        $ids = $this->createQueryBuilder('m')->select('m.id')->where('m.status = :waiting AND m.sendAt <= :now')
            ->setParameter('waiting', ScheduledMessage::WAITING)->setParameter('now', new \DateTimeImmutable(), 'datetime_immutable')
            ->orderBy('m.sendAt', 'ASC')->setMaxResults(5)->getQuery()->getSingleColumnResult();
        foreach ($ids as $id) {
            if ($this->claim((string) $id, ScheduledMessage::SENDING)) {
                $this->getEntityManager()->clear();

                return $this->find($id);
            }
        }

        return null;
    }

    /** From waiting (or failed) to this state, if nobody did it before. */
    public function claim(string $id, string $status): bool
    {
        $query = $this->getEntityManager()->createQueryBuilder()->update(ScheduledMessage::class, 'm')->set('m.status', ':status');
        if (ScheduledMessage::SENDING === $status) {
            $query->set('m.sendAt', ':now')->setParameter('now', new \DateTimeImmutable(), 'datetime_immutable');
        }

        return 1 === $query
            ->where('m.id = :id AND m.status IN (:from)')->setParameter('status', $status)->setParameter('id', $id)
            ->setParameter('from', ScheduledMessage::SENDING === $status ? [ScheduledMessage::WAITING] : [ScheduledMessage::WAITING, ScheduledMessage::FAILED])
            ->getQuery()->execute();
    }
}
