<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\TransferJobRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Copy of another mailbox into this one, once or continuously.
 *
 * It works without its owner: while it exists, both passwords it needs are
 * kept sealed with a key of the application, and forgotten when it ends.
 */
#[ORM\Entity(repositoryClass: TransferJobRepository::class)]
#[ORM\Index(columns: ['status', 'next_run_at'])]
class TransferJob
{
    public const string WAITING = 'waiting';
    public const string RUNNING = 'running';
    public const string DONE = 'done';
    public const string FAILED = 'failed';
    public const string PAUSED = 'paused';

    #[ORM\Id, ORM\Column(length: 24)]
    public string $id;

    #[ORM\Column(length: 254)]
    public string $owner;

    #[ORM\Column(length: 16)]
    public string $sourceId;

    #[ORM\Column(length: 254)]
    public string $address;

    #[ORM\Column]
    public bool $continuous = false;

    /** Messages from this day on; null for all. */
    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $since = null;

    /** Label of the messages brought here, to tell them apart. */
    #[ORM\Column(length: 20, nullable: true)]
    public ?string $keyword = null;

    #[ORM\Column(length: 12)]
    public string $status = self::WAITING;

    /** Where the messages of the other inbox arrive here: Inbox, or a folder. */
    #[ORM\Column(length: 200, options: ['default' => 'INBOX'])]
    public string $inbox = 'INBOX';

    #[ORM\Column]
    public int $total = 0;

    #[ORM\Column]
    public int $seen = 0;

    #[ORM\Column]
    public int $copied = 0;

    /** Already here. */
    #[ORM\Column]
    public int $skipped = 0;

    #[ORM\Column(length: 200)]
    public string $folder = '';

    #[ORM\Column(length: 300)]
    public string $error = '';

    #[ORM\Column]
    public int $failures = 0;

    /** @var array<string, array{v: int, u: int}> folder => UIDVALIDITY, last UID seen */
    #[ORM\Column(type: Types::JSON)]
    public array $progress = [];

    #[ORM\Column(type: Types::TEXT)]
    public string $sourceSecret = '';

    #[ORM\Column(type: Types::TEXT)]
    public string $targetSecret = '';

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $nextRunAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $lastRunAt = null;

    public function __construct(string $owner, ConnectedAccount $source)
    {
        $this->id = bin2hex(random_bytes(12));
        $this->owner = mb_strtolower($owner);
        $this->sourceId = $source->id;
        $this->address = $source->address;
        $this->createdAt = $this->nextRunAt = new \DateTimeImmutable();
    }

    public function isActive(): bool
    {
        return \in_array($this->status, [self::WAITING, self::RUNNING], true);
    }

    public function percent(): int
    {
        return $this->total > 0 ? min(100, (int) floor(100 * $this->seen / $this->total)) : (self::DONE === $this->status ? 100 : 0);
    }
}
