<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\AuditEntryRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Something an administrator did (append-only).
 */
#[ORM\Entity(repositoryClass: AuditEntryRepository::class)]
#[ORM\Index(columns: ['at'])]
class AuditEntry
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $at;

    /**
     * @param array<string, scalar|null> $details
     */
    public function __construct(
        #[ORM\Column(length: 254)] public string $actor,
        #[ORM\Column(length: 60)] public string $action,
        #[ORM\Column(length: 254)] public string $target,
        #[ORM\Column(type: Types::JSON)] public array $details = [],
        #[ORM\Column(length: 45)] public string $ip = '',
    ) {
        $this->at = new \DateTimeImmutable();
    }
}
