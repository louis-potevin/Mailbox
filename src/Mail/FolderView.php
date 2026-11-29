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
    ) {
    }

    public function isInbox(): bool
    {
        return 'INBOX' === strtoupper($this->path);
    }
}
