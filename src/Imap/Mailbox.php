<?php

declare(strict_types=1);

namespace App\Imap;

/**
 * A folder as listed or selected on the server.
 */
final readonly class Mailbox
{
    /**
     * @param list<string> $flags LIST attributes (\Noselect, \Sent, \HasChildren…)
     */
    public function __construct(
        public string $path,
        public string $delimiter,
        public array $flags,
        public int $messages,
        public int $unseen,
        public int $uidValidity,
        public int $uidNext = 0,
    ) {
    }

    public function with(?int $messages = null, ?int $uidValidity = null, ?int $uidNext = null): self
    {
        return new self($this->path, $this->delimiter, $this->flags, $messages ?? $this->messages, $this->unseen, $uidValidity ?? $this->uidValidity, $uidNext ?? $this->uidNext);
    }

    public function hasFlag(string $flag): bool
    {
        return array_any($this->flags, static fn (string $own): bool => 0 === strcasecmp($own, $flag));
    }
}
