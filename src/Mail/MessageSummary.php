<?php

declare(strict_types=1);

namespace App\Mail;

/**
 * One line of a message list.
 */
final class MessageSummary
{
    public function __construct(
        public readonly int $uid,
        public readonly string $subject,
        public readonly string $fromName,
        public readonly string $fromAddress,
        public readonly ?\DateTimeImmutable $date,
        public readonly bool $seen,
        public readonly bool $flagged,
        public readonly bool $answered,
    ) {
    }
}
