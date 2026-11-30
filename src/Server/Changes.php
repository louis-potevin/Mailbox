<?php

declare(strict_types=1);

namespace App\Server;

use Doctrine\ORM\EntityManagerInterface;

/** What is about to change in an entity, for the audit log. */
final readonly class Changes
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    /**
     * @return array<string, string> field => "before → after"
     */
    public function of(object $entity): array
    {
        if (!$this->em->contains($entity)) {
            return [];
        }
        $before = $this->em->getUnitOfWork()->getOriginalEntityData($entity);
        $changes = [];
        foreach ($this->em->getClassMetadata($entity::class)->getFieldNames() as $field) {
            $after = $this->em->getClassMetadata($entity::class)->getFieldValue($entity, $field);
            if (\array_key_exists($field, $before) && $before[$field] != $after) {
                $changes[$field] = self::text($before[$field]).' → '.self::text($after);
            }
        }

        return $changes;
    }

    private static function text(mixed $value): string
    {
        return match (true) {
            true === $value => 'yes',
            false === $value => 'no',
            null === $value, '' === $value => '-',
            $value instanceof \DateTimeInterface => $value->format('Y-m-d'),
            \is_scalar($value) => mb_strimwidth((string) $value, 0, 60, '…'),
            default => mb_strimwidth((string) json_encode($value), 0, 120, '…'),
        };
    }
}
