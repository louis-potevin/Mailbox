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

    /**
     * What can be done to a message of this folder. Enforced by
     * MailboxWriter, and used by the templates to show only that.
     *
     * Trash is the only place (with Junk) where messages are deleted for
     * good; everywhere else, deleting means moving to Trash.
     *
     * @return list<string>
     */
    public function actions(): array
    {
        return match (true) {
            $this->is('\\Trash') => ['read', 'unread', 'restore', 'move', 'delete'],
            $this->is('\\Junk') => ['read', 'unread', 'not-junk', 'move', 'trash', 'delete'],
            $this->is('\\Drafts') => ['flag', 'unflag', 'trash'],
            $this->is('\\Sent') => ['read', 'unread', 'flag', 'unflag', 'label', 'unlabel', 'archive', 'move', 'trash'],
            $this->is('\\Archive') => ['read', 'unread', 'flag', 'unflag', 'label', 'unlabel', 'junk', 'move', 'trash'],
            default => ['read', 'unread', 'flag', 'unflag', 'label', 'unlabel', 'archive', 'junk', 'move', 'trash'],
        };
    }

    public function allows(string $action): bool
    {
        return \in_array($action, $this->actions(), true);
    }

    /** Messages in Trash have to be restored before they can be answered. */
    public function allowsReply(): bool
    {
        return !$this->is('\\Trash') && !$this->is('\\Drafts');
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
