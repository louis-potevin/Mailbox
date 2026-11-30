<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ScheduledMessageRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A message to send later, sealed until then: the server has to send it
 * without its author being there.
 */
#[ORM\Entity(repositoryClass: ScheduledMessageRepository::class)]
#[ORM\Index(columns: ['status', 'send_at'])]
class ScheduledMessage
{
    public const string WAITING = 'waiting';
    public const string SENDING = 'sending';
    public const string FAILED = 'failed';

    #[ORM\Id, ORM\Column(length: 24)]
    public string $id;

    #[ORM\Column(length: 254)]
    public string $owner;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $sendAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $createdAt;

    #[ORM\Column(length: 12)]
    public string $status = self::WAITING;

    #[ORM\Column]
    public int $failures = 0;

    #[ORM\Column(length: 300)]
    public string $error = '';

    /** Subject, recipients, message to send and its draft, sealed. */
    #[ORM\Column(type: Types::TEXT)]
    public string $sealed = '';

    public function __construct(string $owner, \DateTimeImmutable $sendAt)
    {
        $this->id = bin2hex(random_bytes(12));
        $this->owner = mb_strtolower($owner);
        $this->sendAt = $sendAt;
        $this->createdAt = new \DateTimeImmutable();
    }
}
