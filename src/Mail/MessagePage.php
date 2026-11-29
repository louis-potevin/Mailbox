<?php

declare(strict_types=1);

namespace App\Mail;

/**
 * A page of a folder's messages, newest first.
 */
final class MessagePage
{
    /**
     * @param list<MessageSummary> $messages
     */
    public function __construct(
        public readonly array $messages,
        public readonly int $page,
        public readonly int $perPage,
        public readonly int $total,
    ) {
    }

    public function pageCount(): int
    {
        return max(1, (int) ceil($this->total / $this->perPage));
    }

    public function hasPrevious(): bool
    {
        return $this->page > 1;
    }

    public function hasNext(): bool
    {
        return $this->page < $this->pageCount();
    }
}
