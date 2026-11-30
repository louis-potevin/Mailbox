<?php

declare(strict_types=1);

namespace App\Mail;

use App\Imap\Exception\CommandFailed;
use App\Imap\ImapClient;
use App\Imap\SearchCriteria;

/**
 * Finds what fills a folder, and acts on thousands of messages at once.
 */
final readonly class MailboxCleaner
{
    /** The newest messages a report looks at. */
    public const int LIMIT = 20000;

    public function __construct(
        private MailboxSession $mailbox,
        private MailboxWriter $writer,
        private SenderIndex $index,
    ) {
    }

    /**
     * @return array{senders: list<SenderStat>, messages: int, bytes: int, partial: bool}
     */
    public function senders(string $folder, int $limit = 100): array
    {
        $client = $this->select($folder);
        $all = $client->searchUids(SearchCriteria::all());
        $uids = \array_slice($all, 0, self::LIMIT);
        /** @var array<string, SenderStat> $stats */
        $stats = [];
        $bytes = 0;
        $index = $this->index->of($client, $folder, $uids);
        foreach (array_chunk($uids, 1000) as $chunk) {
            foreach ($client->fetch($chunk, ['FLAGS', 'INTERNALDATE', 'RFC822.SIZE']) as $uid => $row) {
                [$address, $name, $unsubscribe] = $index[$uid] ?? ['', '', ''];
                $stat = $stats[$address] ??= new SenderStat($address, $name);
                $size = (int) ($row['RFC822.SIZE'] ?? 0);
                $bytes += $size;
                ++$stat->messages;
                $stat->bytes += $size;
                $stat->unread += \in_array('\\seen', array_map(strtolower(...), ImapClient::strings($row['FLAGS'] ?? [])), true) ? 0 : 1;
                $date = \DateTimeImmutable::createFromFormat('d-M-Y H:i:s O', trim(self::string($row['INTERNALDATE'] ?? null))) ?: null;
                if (null !== $date && (null === $stat->latest || $date > $stat->latest)) {
                    $stat->latest = $date;
                    $stat->name = '' !== $name ? $name : $stat->name;
                }
                if (1 === preg_match('/<\s*(https:\/\/[^<>\s]{1,1000})\s*>/i', $unsubscribe, $m)) {
                    $stat->unsubscribe ??= $m[1];
                }
            }
        }
        usort($stats, static fn (SenderStat $a, SenderStat $b): int => [$b->messages, $b->bytes] <=> [$a->messages, $a->bytes]);

        return ['senders' => \array_slice($stats, 0, $limit), 'messages' => \count($all), 'bytes' => $bytes, 'partial' => \count($all) > \count($uids)];
    }

    /**
     * Acts on every message of one sender. IMAP's FROM finds any address that
     * contains the text: the exact address is checked here.
     */
    public function applyToSender(string $folder, string $address, string $action): Outcome
    {
        set_time_limit(300);
        $client = $this->select($folder);
        $address = mb_strtolower($address);
        $exact = [];
        foreach ($this->index->of($client, $folder, $client->searchUids(SearchCriteria::all())) as $uid => [$from]) {
            if ($from === $address) {
                $exact[] = $uid;
            }
        }

        return $this->writer->apply($folder, $exact, $action);
    }

    /** Messages with an unsubscribe link, among those that match. */
    public function countNewsletters(string $folder, SearchCriteria $criteria): int
    {
        $client = $this->select($folder);
        $matching = array_flip($client->searchUids($criteria));

        return \count(array_filter($this->index->of($client, $folder, $client->searchUids(SearchCriteria::all())), static fn (array $row, int $uid): bool => '' !== $row[2] && isset($matching[$uid]), \ARRAY_FILTER_USE_BOTH));
    }

    public function count(string $folder, SearchCriteria $criteria): int
    {
        return \count($this->select($folder)->searchUids($criteria));
    }

    private function select(string $folder): ImapClient
    {
        $client = $this->mailbox->client();
        try {
            $client->select($folder);
        } catch (CommandFailed $e) {
            throw new \InvalidArgumentException('Unknown folder.', 0, $e);
        }

        return $client;
    }

    /**
     * Address and name of the From header. A light parser: a full one on
     * thousands of messages takes seconds.
     *
     * @return array{string, string}
     */
    public static function sender(string $headers): array
    {
        if (1 !== preg_match('/^From:[ \t]*(.*(?:\r?\n[ \t].*)*)/im', $headers, $m)) {
            return ['', ''];
        }
        $value = trim((string) preg_replace('/\r?\n[ \t]+/', ' ', $m[1]));
        // The last <...> outside the quoted name is the address.
        $bare = (string) preg_replace('/"(?:[^"\\\\]|\\\\.)*"/', '', $value);
        if (1 === preg_match('/<([^<>]*)>[^<>]*$/', $bare, $a)) {
            $name = trim(stripslashes(trim((string) preg_replace('/<[^<>]*>[^<>]*$/', '', $value), " \t\"")));

            return [mb_strtolower(trim($a[1])), mb_substr(mb_decode_mimeheader($name), 0, 200)];
        }

        return [mb_strtolower(mb_substr(trim($bare), 0, 254)), ''];
    }

    private static function string(mixed $value): string
    {
        return \is_scalar($value) || $value instanceof \Stringable ? (string) $value : '';
    }
}
