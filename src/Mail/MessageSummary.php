<?php

declare(strict_types=1);

namespace App\Mail;

/**
 * One line of a message list.
 */
final class MessageSummary
{
    /**
     * @param list<Address> $to
     * @param list<string>  $keywords IMAP keywords (labels)
     */
    public function __construct(
        public readonly int $uid,
        public readonly string $subject,
        public readonly Address $from,
        public readonly array $to,
        public readonly ?\DateTimeImmutable $date,
        public readonly string $preview,
        public readonly bool $seen,
        public readonly bool $flagged,
        public readonly bool $answered,
        public readonly bool $draft,
        public readonly bool $hasAttachments,
        public readonly int $size,
        public readonly array $keywords,
        /** Folder holding the message (lists can span several folders). */
        public readonly string $folder = 'INBOX',
        /** @var list<int> every message of the conversation in this folder */
        public readonly array $threadUids = [],
        /** @var list<string> who wrote in the conversation */
        public readonly array $participants = [],
    ) {
    }

    /**
     * The line of a whole conversation: its latest message, unread if any
     * message is.
     *
     * @param list<self> $messages oldest first
     */
    public static function conversation(array $messages): self
    {
        $last = $messages[array_key_last($messages)];
        $any = static fn (string $property) => [] !== array_filter($messages, static fn (self $m) => $m->{$property});
        $names = array_map(static fn (self $m) => $m->from->label(), $messages);

        return new self(
            $last->uid, $last->subject, $last->from, $last->to, $last->date, $last->preview,
            [] === array_filter($messages, static fn (self $m) => !$m->seen),
            $any('flagged'), $last->answered, $last->draft, $any('hasAttachments'), $last->size,
            array_values(array_unique(array_merge(...array_map(static fn (self $m) => $m->keywords, $messages)))),
            $last->folder,
            array_map(static fn (self $m) => $m->uid, $messages),
            array_values(array_unique($names)),
        );
    }

    public function count(): int
    {
        return max(1, \count($this->threadUids));
    }

    /** UIDs an action on this line applies to: "12" or "12,15,18". */
    public function uidList(): string
    {
        return implode(',', [] === $this->threadUids ? [$this->uid] : $this->threadUids);
    }
}
