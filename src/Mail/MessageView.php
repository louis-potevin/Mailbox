<?php

declare(strict_types=1);

namespace App\Mail;

/**
 * A message opened for reading.
 */
final class MessageView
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
        public readonly int $uid,
        public readonly string $folderPath,
        public readonly string $subject,
        public readonly array $from,
        public readonly array $to,
        public readonly array $cc,
        public readonly array $replyTo,
        public readonly ?\DateTimeImmutable $date,
        /** Sanitized HTML body, or null for a plain-text message. */
        public readonly ?string $html,
        public readonly string $text,
        public readonly bool $hasBlockedImages,
        public readonly bool $flagged,
        public readonly bool $seen,
        public readonly array $attachments,
        public readonly array $keywords,
        public readonly ?string $messageId,
        public readonly array $references,
        public readonly bool $draft = false,
    ) {
    }

    public function sender(): ?Address
    {
        return $this->from[0] ?? null;
    }
}
