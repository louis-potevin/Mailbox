<?php

declare(strict_types=1);

namespace App\Mail;

/**
 * One line of a message list.
 */
final readonly class MessageSummary
{
    /**
     * @param list<Address> $to
     * @param list<string>  $keywords IMAP keywords (labels)
     */
    public function __construct(
        public int $uid,
        public string $subject,
        public Address $from,
        public array $to,
        public ?\DateTimeImmutable $date,
        public string $preview,
        public bool $seen,
        public bool $flagged,
        public bool $answered,
        public bool $draft,
        public bool $hasAttachments,
        public int $size,
        public array $keywords,
        /** Folder holding the message (lists can span several folders). */
        public string $folder = 'INBOX',
        /** @var list<int> every message of the conversation in this folder */
        public array $threadUids = [],
        /** @var list<string> who wrote in the conversation */
        public array $participants = [],
    ) {
    }

    /**
     * The line of a whole conversation: its latest message, unread if any
     * message is.
     *
     * @param non-empty-list<self> $messages oldest first
     */
    public static function conversation(array $messages): self
    {
        $last = array_last($messages);
        $any = static fn (string $property): bool => [] !== array_filter($messages, static fn (self $m) => $m->{$property});
        $names = array_map(static fn (self $m): string => $m->from->label(), $messages);

        return new self(
            $last->uid, $last->subject, $last->from, $last->to, $last->date, $last->preview,
            [] === array_filter($messages, static fn (self $m): bool => !$m->seen),
            $any('flagged'), $last->answered, $last->draft, $any('hasAttachments'), $last->size,
            array_values(array_unique(array_merge(...array_map(static fn (self $m): array => $m->keywords, $messages)))),
            $last->folder,
            array_map(static fn (self $m): int => $m->uid, $messages),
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
