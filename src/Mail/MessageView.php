<?php

declare(strict_types=1);

namespace App\Mail;

use App\Calendar\Invitation;

/**
 * A message opened for reading.
 */
final readonly class MessageView
{
    /**
     * @param list<Address>    $from
     * @param list<Address>    $to
     * @param list<Address>    $cc
     * @param list<Address>    $replyTo
     * @param list<Attachment> $attachments
     * @param list<string>     $keywords
     * @param list<string>     $references
     */
    public function __construct(
        public int $uid,
        public string $folderPath,
        public string $subject,
        public array $from,
        public array $to,
        public array $cc,
        public array $replyTo,
        public ?\DateTimeImmutable $date,
        /** Sanitized HTML body, or null for a plain-text message. */
        public ?string $html,
        public string $text,
        public bool $hasBlockedImages,
        public bool $flagged,
        public bool $seen,
        public array $attachments,
        public array $keywords,
        public ?string $messageId,
        public array $references,
        public bool $draft = false,
        /** 'pass', 'fail', or null when nothing is known. */
        public ?string $authentication = null,
        public ?string $unsubscribe = null,
        /** An event carried by the message, when there is one. */
        public ?Invitation $invitation = null,
        /** The sender takes an unsubscription without a visit (RFC 8058). */
        public bool $oneClickUnsubscribe = false,
        /** The sender asks for a read receipt, sent only if the reader wants. */
        public ?string $receiptTo = null,
    ) {
    }

    public function sender(): ?Address
    {
        return $this->from[0] ?? null;
    }
}
