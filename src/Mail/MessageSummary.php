<?php

declare(strict_types=1);

namespace App\Mail;

/**
 * One line of a message list.
 */
final class MessageSummary
{
    /**
     * @param list<Address> $to
     * @param list<string>  $keywords IMAP keywords (labels)
     */
    public function __construct(
        public readonly int $uid,
        public readonly string $subject,
        public readonly Address $from,
        public readonly array $to,
        public readonly ?\DateTimeImmutable $date,
        public readonly string $preview,
        public readonly bool $seen,
        public readonly bool $flagged,
        public readonly bool $answered,
        public readonly bool $draft,
        public readonly bool $hasAttachments,
        public readonly int $size,
        public readonly array $keywords,
        /** Folder holding the message (lists can span several folders). */
        public readonly string $folder = 'INBOX',
    ) {
    }
}
