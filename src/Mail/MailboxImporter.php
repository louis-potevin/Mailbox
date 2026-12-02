<?php

declare(strict_types=1);

namespace App\Mail;

use App\Imap\Exception\ImapException;
use App\Imap\SearchCriteria;

/**
 * Messages brought from files: .eml, .mbox (Thunderbird, Google Takeout,
 * Apple Mail) and the .zip of our own export. Each keeps its date; one
 * already in the folder (same Message-ID) is not added twice.
 */
final readonly class MailboxImporter
{
    public const int MAX_MESSAGES = 20000;
    public const int MAX_MESSAGE_BYTES = 50_000_000;
    /** Unpacked from a .zip, at most: a small archive must not become a huge one. */
    public const int MAX_UNPACKED_BYTES = 1_000_000_000;

    public function __construct(private MailboxSession $mailbox, private \App\Security\VirusScanner $scanner)
    {
    }

    /**
     * @param list<array{name: string, path: string}> $files uploaded files
     *
     * @return array{added: int, skipped: int, refused: int}
     */
    public function import(array $files, string $folder): array
    {
        $result = ['added' => 0, 'skipped' => 0, 'refused' => 0];
        $client = $this->mailbox->client();
        $client->select($folder);
        foreach ($files as $file) {
            foreach (self::messages($file['name'], $file['path']) as $raw) {
                if ($result['added'] + $result['skipped'] + $result['refused'] >= self::MAX_MESSAGES) {
                    return $result;
                }
                if ('' === trim($raw) || \strlen($raw) > self::MAX_MESSAGE_BYTES || !self::looksLikeMail($raw)) {
                    ++$result['refused'];
                    continue;
                }
                $id = self::header($raw, 'Message-ID');
                if (null !== $id && 1 === preg_match('/^<[^<>\s]{1,250}>$/', $id) && [] !== $client->searchUids(SearchCriteria::all()->header('Message-ID', $id))) {
                    ++$result['skipped'];
                    continue;
                }
                // An imported message does not pass the mail server's scan:
                // it gets its own, and one with malware stays out.
                try {
                    if (null !== $this->scanner->scan($raw)) {
                        ++$result['refused'];
                        continue;
                    }
                } catch (\App\Security\ScannerUnavailable) {
                    ++$result['refused'];
                    continue;
                }
                try {
                    $client->append($folder, self::crlf($raw), ['\\Seen'], self::date($raw));
                    ++$result['added'];
                } catch (ImapException $e) {
                    // Over quota: nothing more fits, stop here and say how far it went.
                    if (str_contains(strtoupper($e->getMessage()), 'QUOTA') || str_contains(strtoupper($e->getMessage()), 'OVERQUOTA')) {
                        throw $e;
                    }
                    ++$result['refused'];
                }
            }
        }

        return $result;
    }

    /**
     * The messages of one file, one at a time.
     *
     * @return \Generator<string>
     */
    public static function messages(string $name, string $path): \Generator
    {
        $extension = strtolower(pathinfo($name, \PATHINFO_EXTENSION));
        $head = (string) file_get_contents($path, false, null, 0, 5);
        if ('zip' === $extension || "PK\x03\x04" === substr($head, 0, 4)) {
            yield from self::fromZip($path);
        } elseif ('mbox' === $extension || 'From ' === $head) {
            $handle = fopen($path, 'r');
            if (false !== $handle) {
                yield from self::fromMbox($handle);
                fclose($handle);
            }
        } else {
            yield (string) file_get_contents($path, false, null, 0, self::MAX_MESSAGE_BYTES + 1);
        }
    }

    /**
     * mbox: each message starts with a "From " line; ">From " lines inside
     * lost one ">" when written (mboxrd), they get it back.
     *
     * @param resource $handle
     *
     * @return \Generator<string>
     */
    public static function fromMbox($handle): \Generator
    {
        $message = null;
        $lineStart = true;
        // Read in bounded pieces: one endless line must not fill the memory.
        while (false !== ($line = fgets($handle, 1 << 20))) {
            $atStart = $lineStart;
            $lineStart = str_ends_with($line, "\n");
            if (!$atStart) {
                if (null !== $message && \strlen($message) <= self::MAX_MESSAGE_BYTES) {
                    $message .= $line;
                }
                continue;
            }
            if (str_starts_with($line, 'From ') && (null === $message || '' === $message || str_ends_with($message, "\n\n") || str_ends_with($message, "\r\n\r\n") || 1 === preg_match('/^From \S+ +\w{3} \w{3} /', $line))) {
                if (null !== $message && '' !== trim($message)) {
                    yield self::trimEnd($message);
                }
                $message = '';
                continue;
            }
            if (null === $message) {
                continue;
            }
            if (1 === preg_match('/^>+From /', $line)) {
                $line = substr($line, 1);
            }
            if (\strlen($message) <= self::MAX_MESSAGE_BYTES) {
                $message .= $line;
            }
        }
        if (null !== $message && '' !== trim($message)) {
            yield self::trimEnd($message);
        }
    }

    /** @return \Generator<string> */
    private static function fromZip(string $path): \Generator
    {
        $zip = new \ZipArchive();
        if (true !== $zip->open($path, \ZipArchive::RDONLY)) {
            return;
        }
        $unpacked = 0;
        for ($i = 0; $i < $zip->numFiles; ++$i) {
            $stat = $zip->statIndex($i);
            if (false === $stat) {
                continue;
            }
            $entry = strtolower($stat['name']);
            $mbox = str_ends_with($entry, '.mbox');
            if (!str_ends_with($entry, '.eml') && !$mbox) {
                continue;
            }
            $unpacked += $stat['size'];
            if ($unpacked > self::MAX_UNPACKED_BYTES) {
                break;
            }
            if ($mbox) {
                $stream = $zip->getStream($stat['name']);
                if (false !== $stream) {
                    yield from self::fromMbox($stream);
                    fclose($stream);
                }
            } elseif ($stat['size'] <= self::MAX_MESSAGE_BYTES) {
                yield (string) $zip->getFromIndex($i, self::MAX_MESSAGE_BYTES + 1);
            }
        }
        $zip->close();
    }

    /** Headers first, with at least a sender or a date: not any text file. */
    public static function looksLikeMail(string $raw): bool
    {
        $end = strpos($raw, "\n\n") ?: strpos($raw, "\r\n\r\n") ?: \strlen($raw);
        $head = substr($raw, 0, min($end, 200_000));

        return 1 === preg_match('/^[!-9;-~]+:/', $head) && 1 === preg_match('/^(From|Date|Message-ID):/mi', $head);
    }

    private static function header(string $raw, string $name): ?string
    {
        $end = strpos($raw, "\n\n") ?: \strlen($raw);
        if (1 !== preg_match('/^'.preg_quote($name, '/').':\s*(.+(?:\r?\n[ \t].+)*)/mi', substr($raw, 0, $end), $m)) {
            return null;
        }

        return trim((string) preg_replace('/\s+/', ' ', $m[1]));
    }

    private static function date(string $raw): ?\DateTimeImmutable
    {
        $value = self::header($raw, 'Date');
        if (null === $value) {
            return null;
        }
        try {
            return new \DateTimeImmutable((string) preg_replace('/\s*\([^)]*\)\s*$/', '', $value));
        } catch (\Exception) {
            return null;
        }
    }

    private static function crlf(string $raw): string
    {
        return (string) preg_replace("/\r?\n/", "\r\n", $raw);
    }

    private static function trimEnd(string $message): string
    {
        return rtrim($message, "\r\n")."\n";
    }
}
