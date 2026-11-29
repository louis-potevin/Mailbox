<?php

declare(strict_types=1);

namespace App\Mail;

/**
 * A folder as shown in the sidebar.
 */
final class FolderView
{
    public function __construct(
        /** IMAP path, as the server names it (used in URLs and commands). */
        public readonly string $path,
        /** Name for display, decoded from IMAP's modified UTF-7. */
        public readonly string $name,
        /** \Sent, \Drafts, \Trash, \Junk, \Archive (RFC 6154) or null. */
        public readonly ?string $specialUse,
        public readonly int $total,
        public readonly int $unseen,
        /** Nesting level: 0 for top-level folders. */
        public readonly int $depth = 0,
        public readonly string $delimiter = '/',
    ) {
    }

    public function isInbox(): bool
    {
        return 'INBOX' === strtoupper($this->path);
    }

    public function isSpecial(): bool
    {
        return $this->isInbox() || null !== $this->specialUse;
    }

    public function is(string $specialUse): bool
    {
        return $specialUse === $this->specialUse;
    }

    /** Display name of the whole path: "Projets › Mailbox". */
    public function fullName(): string
    {
        if ('' === $this->delimiter) {
            return $this->name;
        }

        return implode(' › ', array_map(
            static fn (string $part) => mb_convert_encoding($part, 'UTF-8', 'UTF7-IMAP'),
            explode($this->delimiter, $this->path),
        ));
    }
}
