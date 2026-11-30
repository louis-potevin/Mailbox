<?php

declare(strict_types=1);

namespace App\Mail;

use App\Imap\ImapClient;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * What an action did, and how to undo it when it moved messages.
 */
final readonly class Outcome
{
    /**
     * @param list<int> $uids where the messages are now
     */
    public function __construct(
        public TranslatableMessage $message,
        public ?string $folder = null,
        public array $uids = [],
        public ?string $origin = null,
    ) {
    }

    /** Where the messages are now, as a compact set ("4:4000"). */
    public function set(): string
    {
        return ImapClient::sequenceSet($this->uids);
    }

    public function canUndo(): bool
    {
        return null !== $this->folder && null !== $this->origin && [] !== $this->uids;
    }
}
