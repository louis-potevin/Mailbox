<?php

declare(strict_types=1);

namespace App\Imap;

/**
 * A folder as listed or selected on the server.
 */
final class Mailbox
{
    /**
     * @param list<string> $flags LIST attributes (\Noselect, \Sent, \HasChildren…)
     */
    public function __construct(
        public readonly string $path,
        public readonly string $delimiter,
        public readonly array $flags,
        public readonly int $messages,
        public readonly int $unseen,
        public readonly int $uidValidity,
        public readonly int $uidNext = 0,
    ) {
    }

    public function with(?int $messages = null, ?int $uidValidity = null, ?int $uidNext = null): self
    {
        return new self($this->path, $this->delimiter, $this->flags, $messages ?? $this->messages, $this->unseen, $uidValidity ?? $this->uidValidity, $uidNext ?? $this->uidNext);
    }

    public function hasFlag(string $flag): bool
    {
        foreach ($this->flags as $own) {
            if (0 === strcasecmp($own, $flag)) {
                return true;
            }
        }

        return false;
    }
}
