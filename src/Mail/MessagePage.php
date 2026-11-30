<?php

declare(strict_types=1);

namespace App\Mail;

/**
 * A page of a folder's messages, newest first.
 */
final readonly class MessagePage
{
    /**
     * @param list<MessageSummary> $messages
     */
    public function __construct(
        public array $messages,
        public int $page,
        public int $perPage,
        public int $total,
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
