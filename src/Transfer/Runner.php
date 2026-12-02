<?php

declare(strict_types=1);

namespace App\Transfer;

use App\Billing\Plans;
use App\Entity\TransferJob;
use App\Imap\Exception\CommandFailed;
use App\Imap\Exception\ImapException;
use App\Imap\ImapClient;
use App\Imap\Mailbox;
use App\Imap\SearchCriteria;
use App\Mail\Exception\InvalidCredentials;
use App\Mail\Exception\MailServerUnavailable;
use App\Mail\ImapConnector;
use App\Repository\ConnectedAccountRepository;
use App\Repository\TransferJobRepository;
use App\Server\SecurityNotifier;
use Psr\Log\LoggerInterface;

/**
 * Copies messages from one mailbox to another: folders, dates, flags. It can
 * stop anywhere and go on later; a message already here is not copied again.
 */
final readonly class Runner
{
    private const int BATCH_BYTES = 8_000_000;
    private const int BATCH_MESSAGES = 25;
    private const int MAX_MESSAGE = 60_000_000;
    private const int MAX_FAILURES = 6;

    public function __construct(
        private ImapConnector $imap,
        private Transfers $transfers,
        private Plans $plans,
        private TransferJobRepository $jobs,
        private ConnectedAccountRepository $accounts,
        private SecurityNotifier $notifier,
        private LoggerInterface $logger,
    ) {
    }

    /** Works until it is finished, or for this time. */
    public function run(TransferJob $job, int $seconds = 60): void
    {
        $deadline = time() + $seconds;
        $source = $this->accounts->own($job->owner, $job->sourceId);
        $passwords = $this->transfers->passwords($job);
        if (null === $source || null === $passwords) {
            $job->error = 'The source mailbox is no longer connected.';
            $this->transfers->end($job, TransferJob::FAILED);

            return;
        }
        if ($job->continuous && !$this->transfers->isAllowed($job)) {
            $job->error = 'Continuous transfers are not part of your plan any more.';
            $job->status = TransferJob::PAUSED;
            $this->jobs->save($job);

            return;
        }
        $from = $to = null;
        try {
            $from = $this->imap->connectTo($source, $passwords[0]);
            $to = $this->imap->connect($job->owner, $passwords[1]);
            $finished = $this->copy($job, $from, $to, $deadline);
            $job->failures = 0;
            $job->error = '';
            $this->next($job, $finished);
        } catch (InvalidCredentials) {
            $this->stop($job, 'One of the mailboxes refused its password.');
        } catch (\InvalidArgumentException $e) {
            $this->stop($job, $e->getMessage());
        } catch (CommandFailed $e) {
            if ('OVERQUOTA' === $e->responseCode) {
                $this->stop($job, 'Your mailbox is full. Free some space, then resume.');
            } else {
                $this->retry($job, $e);
            }
        } catch (ImapException|MailServerUnavailable $e) {
            $this->retry($job, $e);
        } finally {
            $from?->logout();
            $to?->logout();
        }
    }

    private function copy(TransferJob $job, ImapClient $from, ImapClient $to, int $deadline): bool
    {
        $targets = $to->listMailboxes();
        $known = null;
        $folders = self::folders($from->listMailboxes());
        if ($job->continuous) {
            // Unfinished messages are written over there.
            $folders = array_values(array_filter($folders, static fn (Mailbox $m): bool => !$m->hasFlag('\\Drafts')));
        }
        $this->count($job, $from, $folders);
        foreach ($folders as $folder) {
            $info = $from->select($folder->path, true);
            $state = $job->progress[$folder->path] ?? ['v' => 0, 'u' => 0];
            if ($state['v'] !== $info->uidValidity) {
                $state = ['v' => $info->uidValidity, 'u' => 0];
            }
            $uids = array_values(array_filter($from->searchUids(self::criteria($job)), static fn (int $uid): bool => $uid > $state['u']));
            sort($uids);
            if ([] === $uids) {
                continue;
            }
            $known ??= $this->identifiers($to, $targets);
            $path = $this->target($to, $targets, $folder, $job->inbox);
            $job->folder = mb_substr(mb_convert_encoding($folder->path, 'UTF-8', 'UTF7-IMAP'), 0, 200);
            $sizes = [];
            foreach (array_chunk($uids, 500) as $chunk) {
                foreach ($from->fetch($chunk, ['RFC822.SIZE', 'BODY.PEEK[HEADER.FIELDS (MESSAGE-ID)]']) as $uid => $row) {
                    $sizes[$uid] = [(int) ($row['RFC822.SIZE'] ?? 0), self::identifier(self::string($row['BODY[HEADER.FIELDS (MESSAGE-ID)]'] ?? ''))];
                }
            }
            foreach (self::batches($uids, $sizes) as $batch) {
                $wanted = [];
                foreach ($batch as $uid) {
                    [$size, $identifier] = $sizes[$uid] ?? [0, null];
                    if ((null !== $identifier && isset($known[$identifier])) || $size > self::MAX_MESSAGE) {
                        ++$job->skipped;
                    } else {
                        $wanted[] = $uid;
                    }
                }
                foreach ($from->fetch($wanted, ['FLAGS', 'INTERNALDATE', 'BODY.PEEK[]']) as $uid => $row) {
                    $raw = self::string($row['BODY[]'] ?? '');
                    if ('' === $raw) {
                        continue;
                    }
                    $date = \DateTimeImmutable::createFromFormat('d-M-Y H:i:s O', trim(self::string($row['INTERNALDATE'] ?? ''))) ?: null;
                    $to->append($path, (string) preg_replace('/(?<!\r)\n/', "\r\n", $raw), $this->flags($job, ImapClient::strings($row['FLAGS'] ?? [])), $date);
                    ++$job->copied;
                    if (null !== ($identifier = $sizes[$uid][1] ?? null)) {
                        $known[$identifier] = true;
                    }
                }
                $job->seen += \count($batch);
                $job->progress[$folder->path] = ['v' => $state['v'], 'u' => max($batch)];
                $job->lastRunAt = new \DateTimeImmutable();
                if (!$this->save($job)) {
                    return false;
                }
                if (time() >= $deadline) {
                    return false;
                }
            }
        }

        return true;
    }

    /** Saves, unless the owner paused or removed it meanwhile. */
    private function save(TransferJob $job): bool
    {
        $status = $this->jobs->createQueryBuilder('j')->select('j.status')->where('j.id = :id')->setParameter('id', $job->id)->getQuery()->getOneOrNullResult()['status'] ?? null;
        if (TransferJob::RUNNING !== $status) {
            $job->status = $status ?? TransferJob::DONE;
            if (null === $status) {
                return false;
            }
            $this->jobs->save($job);

            return false;
        }
        $this->jobs->save($job);

        return true;
    }

    private function next(TransferJob $job, bool $finished): void
    {
        if (TransferJob::RUNNING !== $job->status) {
            return;
        }
        if ($finished && !$job->continuous) {
            $job->folder = '';
            $this->transfers->end($job, TransferJob::DONE);
            $this->notifier->notice($job->owner, 'Transfer finished: {address}', '{copied} messages of {address} were copied here; {skipped} were already here.', ['address' => $job->address, 'copied' => $job->copied, 'skipped' => $job->skipped]);

            return;
        }
        $job->status = TransferJob::WAITING;
        $job->nextRunAt = new \DateTimeImmutable($finished ? '+'.$this->plans->receiveMinutes($job->owner).' minutes' : 'now');
        $this->jobs->save($job);
    }

    private function stop(TransferJob $job, string $error): void
    {
        $job->status = TransferJob::FAILED;
        $job->error = $error;
        $this->jobs->save($job);
        $this->notifier->notice($job->owner, 'Transfer stopped: {address}', 'The transfer of {address} stopped. Open Settings › Transfer to see why and resume it.', ['address' => $job->address]);
    }

    private function retry(TransferJob $job, \Throwable $e): void
    {
        $this->logger->warning('Transfer {id}: {error}', ['id' => $job->id, 'error' => $e->getMessage()]);
        if (++$job->failures >= self::MAX_FAILURES) {
            $this->stop($job, 'A server does not answer.');

            return;
        }
        $job->status = TransferJob::WAITING;
        $job->error = 'A server does not answer. Trying again soon.';
        $job->nextRunAt = new \DateTimeImmutable('+'.(2 ** $job->failures).' minutes');
        $this->jobs->save($job);
    }

    /**
     * What is copied, the inbox first. Not spam, Trash, nor folders that only
     * show messages of others; "all mail" last, for what is nowhere else.
     *
     * @param list<Mailbox> $all
     *
     * @return list<Mailbox>
     */
    public static function folders(array $all): array
    {
        $kept = array_filter($all, static fn (Mailbox $m): bool => !$m->hasFlag('\\Noselect') && !$m->hasFlag('\\NonExistent')
            && !$m->hasFlag('\\Junk') && !$m->hasFlag('\\Trash') && !$m->hasFlag('\\Flagged') && !$m->hasFlag('\\Important')
            && 1 !== preg_match('/^(INBOX[.\/])?(spam|junk|junk e-?mail|bulk mail|trash|deleted( items| messages)?|corbeille|ind(&AOk-|e)sirables?|courrier ind(&AOk-|e)sirable)$/i', $m->path));
        usort($kept, static fn (Mailbox $a, Mailbox $b): int => [self::rank($a), $a->path] <=> [self::rank($b), $b->path]);

        return $kept;
    }

    private static function rank(Mailbox $m): int
    {
        return match (true) {
            0 === strcasecmp('INBOX', $m->path) => 0,
            $m->hasFlag('\\All') => 9,
            $m->hasFlag('\\Sent'), $m->hasFlag('\\Drafts') => 1,
            $m->hasFlag('\\Archive') => 8,
            default => 5,
        };
    }

    /**
     * @param list<Mailbox> $targets
     */
    private function target(ImapClient $to, array &$targets, Mailbox $folder, string $inbox = 'INBOX'): string
    {
        $role = match (true) {
            0 === strcasecmp('INBOX', $folder->path) => 'INBOX',
            $folder->hasFlag('\\Sent'), 1 === preg_match('/^(INBOX[.\/])?(sent|sent items|sent mail|sent messages|envoy(&AOk-|e)s?|messages envoy(&AOk-|e)s|(&AMk-|e)l(&AOk-|e)ments envoy(&AOk-|e)s)$/i', $folder->path) => '\\Sent',
            $folder->hasFlag('\\Drafts') || 1 === preg_match('/^(INBOX[.\/])?(drafts?|brouillons?)$/i', $folder->path) => '\\Drafts',
            $folder->hasFlag('\\Archive'), $folder->hasFlag('\\All') => '\\Archive',
            default => null,
        };
        if ('INBOX' === $role && 'INBOX' === $inbox) {
            return 'INBOX';
        }
        if ('INBOX' === $role) {
            if (!\in_array($inbox, array_map(static fn (Mailbox $m): string => $m->path, $targets), true)) {
                $to->createMailbox($inbox);
                $targets[] = new Mailbox($inbox, '/', [], 0, 0, 0);
            }

            return $inbox;
        }
        foreach ($targets as $target) {
            if (null !== $role && $target->hasFlag($role)) {
                return $target->path;
            }
        }
        $path = self::path($folder);
        $known = array_map(static fn (Mailbox $m): string => $m->path, $targets);
        if (!\in_array($path, $known, true)) {
            $to->createMailbox($path);
            $targets[] = new Mailbox($path, '/', [], 0, 0, 0);
        }

        return $path;
    }

    /** The same folder here: "INBOX.Clients.2025" becomes "Clients/2025". */
    public static function path(Mailbox $folder): string
    {
        $parts = '' === $folder->delimiter ? [$folder->path] : explode($folder->delimiter, $folder->path);
        if (\count($parts) > 1 && 0 === strcasecmp('INBOX', $parts[0])) {
            array_shift($parts);
        }
        // "[Gmail]/…" is not a folder of the user.
        if (\count($parts) > 1 && 1 === preg_match('/^\[.*\]$/', $parts[0])) {
            array_shift($parts);
        }
        $parts = array_map(static fn (string $p): string => trim(str_replace(['/', '*', '%', "\0"], '-', $p)) ?: '-', $parts);

        return implode('/', \array_slice($parts, 0, 8));
    }

    /**
     * @param list<Mailbox> $folders
     */
    private function count(TransferJob $job, ImapClient $from, array $folders): void
    {
        $total = 0;
        foreach ($folders as $folder) {
            $info = $from->select($folder->path, true);
            $state = $job->progress[$folder->path] ?? ['v' => 0, 'u' => 0];
            $after = $state['v'] === $info->uidValidity ? $state['u'] : 0;
            $total += \count(array_filter($from->searchUids(self::criteria($job)), static fn (int $uid): bool => $uid > $after));
        }
        $job->total = $job->seen + $total;
        $this->jobs->save($job);
    }

    /**
     * Message-IDs already here.
     *
     * @param list<Mailbox> $targets
     *
     * @return array<string, true>
     */
    private function identifiers(ImapClient $to, array $targets): array
    {
        $known = [];
        foreach ($targets as $folder) {
            if ($folder->hasFlag('\\Noselect') || $folder->hasFlag('\\Junk') || 0 === $folder->messages) {
                continue;
            }
            $to->select($folder->path, true);
            foreach (array_chunk($to->searchUids(SearchCriteria::all()), 1000) as $chunk) {
                foreach ($to->fetch($chunk, ['BODY.PEEK[HEADER.FIELDS (MESSAGE-ID)]']) as $row) {
                    $identifier = self::identifier(self::string($row['BODY[HEADER.FIELDS (MESSAGE-ID)]'] ?? ''));
                    if (null !== $identifier) {
                        $known[$identifier] = true;
                    }
                }
            }
        }

        return $known;
    }

    private static function criteria(TransferJob $job): SearchCriteria
    {
        $criteria = SearchCriteria::all();

        return null === $job->since ? $criteria : $criteria->date('SINCE', $job->since);
    }

    public static function identifier(string $header): ?string
    {
        // As a digest: hundreds of thousands stay in memory.
        return 1 === preg_match('/<([^<>\s]{3,})>/', $header, $m) ? hash('xxh128', $m[1], true) : null;
    }

    /**
     * @param list<string> $flags
     *
     * @return list<string>
     */
    private function flags(TransferJob $job, array $flags): array
    {
        $kept = array_values(array_filter(['\\Seen', '\\Flagged', '\\Answered', '\\Draft'], static fn (string $f): bool => [] !== array_filter($flags, static fn (string $own): bool => 0 === strcasecmp($own, $f))));
        if (null !== $job->keyword) {
            $kept[] = $job->keyword;
        }

        return $kept;
    }

    /**
     * @param list<int>                           $uids
     * @param array<int, array{int, string|null}> $sizes
     *
     * @return \Generator<non-empty-list<int>>
     */
    private static function batches(array $uids, array $sizes): \Generator
    {
        $batch = [];
        $bytes = 0;
        foreach ($uids as $uid) {
            $size = $sizes[$uid][0] ?? 0;
            if ([] !== $batch && ($bytes + $size > self::BATCH_BYTES || \count($batch) >= self::BATCH_MESSAGES)) {
                yield $batch;
                [$batch, $bytes] = [[], 0];
            }
            $batch[] = $uid;
            $bytes += $size;
        }
        if ([] !== $batch) {
            yield $batch;
        }
    }

    private static function string(mixed $value): string
    {
        return \is_scalar($value) || $value instanceof \Stringable ? (string) $value : '';
    }
}
