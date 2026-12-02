<?php

declare(strict_types=1);

namespace App\Mail;

use App\Entity\MailFilter;
use App\Imap\SearchCriteria;

/**
 * Runs a filter on messages already received, the way the mail server runs
 * it on new ones. Forwarding is left out: old mail is not sent again, and
 * "delete" moves to Trash rather than destroying.
 */
final readonly class FilterRunner
{
    /** Beyond this, the rest waits for another run. */
    public const int LIMIT = 5000;

    public function __construct(
        private MailboxSession $mailbox,
        private MailboxReader $reader,
        private MailboxWriter $writer,
    ) {
    }

    /**
     * @return int how many messages matched
     */
    public function run(MailFilter $filter, string $folderPath = 'INBOX'): int
    {
        $criteria = $this->criteria($filter);
        if (null === $criteria) {
            return 0;
        }
        set_time_limit(300);
        $client = $this->mailbox->client();
        $client->select($folderPath);
        $uids = \array_slice($client->searchUids($criteria), -self::LIMIT);
        if ([] !== $uids && $this->needsCheck($filter)) {
            $uids = array_values(array_map(
                static fn (MessageSummary $m): int => $m->uid,
                array_filter($this->reader->summaries($client, $uids, $folderPath), fn (MessageSummary $m): bool => $this->matches($filter, $m)),
            ));
        }
        if ([] === $uids) {
            return 0;
        }
        // Flags first, then at most one move: the messages leave the folder.
        $move = null;
        foreach ($filter->actions as $action) {
            match ($action['type']) {
                'read' => $this->writer->apply($folderPath, $uids, 'read'),
                'star' => $this->writer->apply($folderPath, $uids, 'flag'),
                'label' => $this->writer->apply($folderPath, $uids, 'label', $action['value']),
                'move' => $move ??= ['move', $action['value']],
                'discard' => $move = ['trash', null],
                default => null,
            };
        }
        if (null !== $move && $move[1] !== $folderPath) {
            $this->writer->apply($folderPath, $uids, $move[0], $move[1]);
        }

        return \count($uids);
    }

    /** What IMAP can search; exact comparisons are checked afterwards. */
    private function criteria(MailFilter $filter): ?SearchCriteria
    {
        $all = null;
        foreach ($filter->conditions as $c) {
            $one = SearchCriteria::all();
            $value = trim($c['value']);
            if ('size' === $c['field']) {
                if (!ctype_digit($value)) {
                    return null;
                }
                'over' === $c['operator'] ? $one->larger((int) $value * 1024) : $one->smaller((int) $value * 1024);
            } else {
                $key = ['from' => 'FROM', 'to' => 'TO', 'subject' => 'SUBJECT', 'body' => 'BODY'][$c['field']] ?? null;
                if (null === $key || '' === $value) {
                    return null;
                }
                $one = 'not-contains' === $c['operator'] ? SearchCriteria::all()->with(SearchCriteria::all()->text($key, $value), true) : $one->text($key, $value);
            }
            $all = null === $all ? $one : ($filter->matchAll ? $all->with($one) : SearchCriteria::either($all, $one));
        }

        return $all;
    }

    private function needsCheck(MailFilter $filter): bool
    {
        foreach ($filter->conditions as $c) {
            if (\in_array($c['operator'], ['is', 'starts', 'ends'], true) && \in_array($c['field'], ['from', 'subject'], true)) {
                return true;
            }
        }

        return false;
    }

    private function matches(MailFilter $filter, MessageSummary $m): bool
    {
        $results = [];
        foreach ($filter->conditions as $c) {
            $subject = match ($c['field']) {
                'from' => $m->from->address,
                'subject' => $m->subject,
                default => null,
            };
            $value = mb_strtolower(trim($c['value']));
            $subject = null === $subject ? null : mb_strtolower($subject);
            $results[] = null === $subject || match ($c['operator']) {
                'is' => $subject === $value,
                'starts' => str_starts_with($subject, $value),
                'ends' => str_ends_with($subject, $value),
                // Already narrowed by the server.
                default => true,
            };
        }

        return $filter->matchAll ? !\in_array(false, $results, true) : \in_array(true, $results, true);
    }
}
