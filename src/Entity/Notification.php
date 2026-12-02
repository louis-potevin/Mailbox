<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\NotificationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A notice from the people who run the service, for one account. One send
 * to many accounts makes one row each, sharing a batch.
 */
#[ORM\Entity(repositoryClass: NotificationRepository::class)]
#[ORM\Index(name: 'notification_recipient', columns: ['recipient', 'read_at'])]
#[ORM\Index(name: 'notification_batch', columns: ['batch'])]
class Notification
{
    /** Written by an administrator. */
    public const string MESSAGE = 'message';
    /** A plan was changed: keep the current version, or take the new one. */
    public const string PLAN = 'plan';

    public const int TITLE_MAX = 120;
    public const int BODY_MAX = 4000;

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 254)]
    public string $recipient;

    #[ORM\Column(length: 16)]
    public string $batch;

    #[ORM\Column(length: 16)]
    public string $kind = self::MESSAGE;

    /** "info" or "important" (shown first, in colour). */
    #[ORM\Column(length: 12)]
    public string $level = 'info';

    #[ORM\Column(length: self::TITLE_MAX)]
    public string $title = '';

    #[ORM\Column(type: Types::TEXT)]
    public string $body = '';

    /** A page of this site ("/settings/plan") or an https address. */
    #[ORM\Column(length: 500)]
    public string $link = '';

    #[ORM\Column(length: 254)]
    public string $sender = '';

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $readAt = null;

    /** For a plan change: the version kept for the account until it chooses. */
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    public ?Plan $previous = null;

    /** For a plan change: "kept" or "updated", once chosen. */
    #[ORM\Column(length: 12)]
    public string $answer = '';

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $answeredAt = null;

    public function __construct(string $recipient, string $batch)
    {
        $this->recipient = mb_strtolower($recipient);
        $this->batch = $batch;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function isUnread(): bool
    {
        return null === $this->readAt;
    }

    /** A plan change that still waits for the account's choice. */
    public function awaitsChoice(): bool
    {
        return self::PLAN === $this->kind && '' === $this->answer && null !== $this->previous;
    }

    /** A link that cannot lead out of the site unnoticed: a path here, or https. */
    public static function safeLink(string $link): string
    {
        $link = trim($link);
        if ('' === $link || mb_strlen($link) > 500 || 1 === preg_match('/[\s\x00-\x1f\\\\]/', $link)) {
            return '';
        }
        if (str_starts_with($link, '/') && !str_starts_with($link, '//')) {
            return $link;
        }

        return 1 === preg_match('~^https://[a-z0-9.-]+(:\d+)?(/[^\s]*)?$~i', $link) ? $link : '';
    }
}
