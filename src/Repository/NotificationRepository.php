<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Notification;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Notification>
 */
class NotificationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Notification::class);
    }

    public function save(Notification ...$notifications): void
    {
        foreach ($notifications as $notification) {
            $this->getEntityManager()->persist($notification);
        }
        $this->getEntityManager()->flush();
    }

    /** One of the account's own, never another's. */
    public function own(string $recipient, int $id): ?Notification
    {
        return $this->findOneBy(['id' => $id, 'recipient' => mb_strtolower($recipient)]);
    }

    /**
     * @return list<Notification> newest first; plan choices still to make on top
     */
    public function forRecipient(string $recipient, int $limit = 100): array
    {
        $all = $this->findBy(['recipient' => mb_strtolower($recipient)], ['createdAt' => 'DESC', 'id' => 'DESC'], $limit);
        usort($all, static fn (Notification $a, Notification $b): int => [$b->awaitsChoice(), $b->createdAt] <=> [$a->awaitsChoice(), $a->createdAt]);

        return $all;
    }

    public function unread(string $recipient): int
    {
        return $this->count(['recipient' => mb_strtolower($recipient), 'readAt' => null]);
    }

    public function readAll(string $recipient): void
    {
        $this->createQueryBuilder('n')->update()
            ->set('n.readAt', ':now')->where('n.recipient = :r')->andWhere('n.readAt IS NULL')
            ->setParameter('now', new \DateTimeImmutable())->setParameter('r', mb_strtolower($recipient))
            ->getQuery()->execute();
    }

    /**
     * What was sent, one line per batch, newest first.
     *
     * @return list<array{batch: string, kind: string, level: string, title: string, sender: string, created: \DateTimeImmutable, total: int, read: int}>
     */
    public function batches(int $limit = 50): array
    {
        $rows = $this->createQueryBuilder('n')
            ->select('n.batch, n.kind, n.level, n.title, n.sender, MIN(n.createdAt) AS created, COUNT(n.id) AS total, COUNT(n.readAt) AS read')
            ->groupBy('n.batch, n.kind, n.level, n.title, n.sender')
            ->orderBy('created', 'DESC')->setMaxResults($limit)
            ->getQuery()->getArrayResult();

        return array_values(array_map(static fn (array $r): array => [
            'batch' => (string) $r['batch'], 'kind' => (string) $r['kind'], 'level' => (string) $r['level'], 'title' => (string) $r['title'], 'sender' => (string) $r['sender'],
            'created' => $r['created'] instanceof \DateTimeImmutable ? $r['created'] : new \DateTimeImmutable((string) $r['created']),
            'total' => (int) $r['total'], 'read' => (int) $r['read'],
        ], $rows));
    }

    /** Takes back a send: it disappears from every account. */
    public function removeBatch(string $batch): int
    {
        return (int) $this->createQueryBuilder('n')->delete()->where('n.batch = :b')->andWhere('n.kind = :k')
            ->setParameter('b', $batch)->setParameter('k', Notification::MESSAGE)->getQuery()->execute();
    }

    /** Erased with the account. */
    public function removeFor(string $recipient): void
    {
        $this->createQueryBuilder('n')->delete()->where('n.recipient = :r')->setParameter('r', mb_strtolower($recipient))->getQuery()->execute();
    }
}
