<?php

declare(strict_types=1);

namespace App\Mail;

/**
 * A message opened for reading.
 */
final class MessageView
{
    /**
     * @param list<Address> $from
     * @param list<Address> $to
     * @param list<Address> $cc
     */
    public function __construct(
        public readonly int $uid,
        public readonly string $folderPath,
        public readonly string $subject,
        public readonly array $from,
        public readonly array $to,
        public readonly array $cc,
        public readonly ?\DateTimeImmutable $date,
        /** Sanitized HTML body, or null for a plain-text message. */
        public readonly ?string $html,
        public readonly string $text,
        public readonly bool $hasBlockedImages,
        public readonly bool $flagged,
    ) {
    }
}
