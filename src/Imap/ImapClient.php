<?php

declare(strict_types=1);

namespace App\Imap;

use App\Imap\Exception\CommandFailed;
use App\Imap\Exception\ConnectionFailed;
use App\Imap\Exception\ImapException;
use App\Imap\Exception\ProtocolError;

/**
 * A small, strict IMAP4rev1 client (RFC 3501 and the extensions the
 * application uses: UIDPLUS, MOVE, SORT, LIST-STATUS, SPECIAL-USE, LITERAL+,
 * PREVIEW).
 *
 * Every value sent to the server goes through quote(): it becomes a quoted
 * string or a literal, never raw command text, so a search term or a folder
 * name cannot inject IMAP commands. Responses are read by a real tokenizer
 * (atoms, strings, literals, lists, BODY[...] sections).
 */
final class ImapClient
{
    /** Largest literal accepted from the server (a whole message). */
    private const MAX_LITERAL = 64 * 1024 * 1024;
    private string $buffer = '';
    private int $tagCounter = 0;
    /** @var array<string, true> */
    private array $capabilities = [];
    private ?string $selected = null;
    private ?Mailbox $selectedInfo = null;

    /**
     * @param resource $stream
     */
    private function __construct(private $stream)
    {
    }

    /**
     * @param 'ssl'|'starttls' $encryption
     *
     * @throws ImapException
     */
    public static function connect(string $host, int $port, string $encryption, bool $verifyTls, int $timeout = 15, ?string $peerName = null): self
    {
        $context = stream_context_create(['ssl' => [
            'verify_peer' => $verifyTls,
            'verify_peer_name' => $verifyTls,
            'allow_self_signed' => !$verifyTls,
            'peer_name' => $peerName ?? $host,
            'SNI_enabled' => true,
        ]]);
        $scheme = 'ssl' === $encryption ? 'tls' : 'tcp';
        $stream = @stream_socket_client(\sprintf('%s://%s:%d', $scheme, str_contains($host, ':') ? '['.$host.']' : $host, $port), $errno, $error, $timeout, \STREAM_CLIENT_CONNECT, $context);
        if (false === $stream) {
            throw new ConnectionFailed(\sprintf('Cannot reach %s:%d (%s).', $host, $port, $error ?: 'unknown error'));
        }
        stream_set_timeout($stream, $timeout);

        $client = new self($stream);
        $greeting = $client->readResponse();
        if ('BYE' === $greeting->status) {
            throw new ConnectionFailed('The server refused the connection: '.$greeting->text);
        }
        $client->parseCapabilityCode($greeting->code);

        if ('starttls' === $encryption) {
            $client->command('STARTTLS');
            if (!stream_socket_enable_crypto($stream, true, \STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | \STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                throw new ConnectionFailed('TLS negotiation failed.');
            }
            $client->capabilities = [];
        }

        return $client;
    }

    /**
     * @throws ImapException CommandFailed with code AUTHENTICATIONFAILED on a wrong password
     */
    public function login(string $user, #[\SensitiveParameter] string $password): void
    {
        $response = $this->command('LOGIN ? ?', [$user, $password]);
        $this->parseCapabilityCode($response->code);
    }

    public function logout(): void
    {
        try {
            $this->command('LOGOUT');
        } catch (\Throwable) {
            // Closing anyway.
        }
        if (\is_resource($this->stream)) {
            fclose($this->stream);
        }
    }

    public function has(string $capability): bool
    {
        if ([] === $this->capabilities) {
            $this->parseCapabilities($this->command('CAPABILITY')->first('CAPABILITY') ?? []);
        }

        return isset($this->capabilities[strtoupper($capability)]);
    }

    /**
     * Every folder, with its special use (RFC 6154) and counters, in one
     * round trip when the server supports LIST-STATUS.
     *
     * @return list<Mailbox>
     */
    public function listMailboxes(): array
    {
        $withStatus = $this->has('LIST-STATUS');
        $response = $this->command($withStatus
            ? 'LIST "" "*" RETURN (SPECIAL-USE STATUS (MESSAGES UNSEEN UIDVALIDITY))'
            : 'LIST "" "*"');

        $status = [];
        foreach ($response->all('STATUS') as $data) {
            $status[self::string($data[0])] = self::pairs($data[1] ?? []);
        }
        $mailboxes = [];
        foreach ($response->all('LIST') as $data) {
            [$flags, $delimiter, $path] = [$data[0] ?? [], $data[1] ?? null, self::string($data[2] ?? '')];
            $counters = $status[$path] ?? null;
            if (null === $counters && !$withStatus && !\in_array('\\Noselect', (array) $flags, true)) {
                $counters = self::pairs($this->command('STATUS ? (MESSAGES UNSEEN UIDVALIDITY)', [$path])->first('STATUS')[1] ?? []);
            }
            $mailboxes[] = new Mailbox(
                path: $path,
                delimiter: null === $delimiter ? '' : self::string($delimiter),
                flags: self::strings($flags),
                messages: (int) ($counters['MESSAGES'] ?? 0),
                unseen: (int) ($counters['UNSEEN'] ?? 0),
                uidValidity: (int) ($counters['UIDVALIDITY'] ?? 0),
            );
        }

        return $mailboxes;
    }

    /**
     * Selects a folder for the following commands (kept if already selected).
     */
    public function select(string $path, bool $readOnly = false): Mailbox
    {
        if ($this->selected === $path && null !== $this->selectedInfo) {
            return $this->selectedInfo;
        }
        $response = $this->command(($readOnly ? 'EXAMINE' : 'SELECT').' ?', [$path]);
        $info = new Mailbox($path, '', [], 0, 0, 0);
        foreach ($response->untagged as $line) {
            if ('EXISTS' === $line->type) {
                $info = $info->with(messages: (int) $line->number);
            }
            if ('OK' === $line->type && \is_array($line->code) && 'UIDVALIDITY' === strtoupper((string) ($line->code[0] ?? ''))) {
                $info = $info->with(uidValidity: (int) $line->code[1]);
            }
            if ('OK' === $line->type && \is_array($line->code) && 'UIDNEXT' === strtoupper((string) ($line->code[0] ?? ''))) {
                $info = $info->with(uidNext: (int) $line->code[1]);
            }
        }
        $this->selected = $path;

        return $this->selectedInfo = $info;
    }

    /**
     * UIDs matching a search, newest first: sorted by date on the server
     * when it supports SORT, by UID otherwise.
     *
     * @param SearchCriteria $criteria built from user input, safely quoted
     *
     * @return list<int>
     */
    public function searchUids(SearchCriteria $criteria): array
    {
        [$text, $values] = $criteria->compile();
        if ($this->has('SORT')) {
            // Turned round here: in the same second, the last one first as well.
            $response = $this->command('UID SORT (DATE) UTF-8 '.$text, $values);
            $uids = array_reverse($response->first('SORT') ?? []);
        } else {
            $response = $this->command('UID SEARCH CHARSET UTF-8 '.$text, $values);
            $uids = $response->first('SEARCH') ?? [];
            rsort($uids, \SORT_NUMERIC);
        }

        return array_values(array_map(intval(...), $uids));
    }

    /**
     * Matching messages grouped into conversations (THREAD=REFS, RFC 5256),
     * the most recently active first. One message per group when the server
     * cannot thread.
     *
     * @return list<list<int>> UIDs of each conversation, oldest first
     */
    public function threads(SearchCriteria $criteria): array
    {
        if (!$this->has('THREAD=REFS')) {
            return array_map(static fn (int $uid): array => [$uid], $this->searchUids($criteria));
        }
        [$text, $values] = $criteria->compile();
        $response = $this->command('UID THREAD REFS UTF-8 '.$text, $values);
        $threads = [];
        foreach ($response->first('THREAD') ?? [] as $tree) {
            $uids = [];
            $flat = (array) $tree;
            array_walk_recursive($flat, static function (mixed $uid) use (&$uids): void { $uids[] = (int) $uid; });
            sort($uids);
            $threads[] = $uids;
        }

        // The server puts the most recently active last.
        return array_reverse($threads);
    }

    /**
     * @param list<int>    $uids
     * @param list<string> $items FETCH items, e.g. ['FLAGS', 'BODYSTRUCTURE']
     *
     * @return array<int, array<string, mixed>> by UID, item name (upper case,
     *                                          without .PEEK) => value
     */
    public function fetch(array $uids, array $items): array
    {
        if ([] === $uids) {
            return [];
        }
        $result = [];
        foreach (self::sequenceSets($uids) as $set) {
            try {
                $response = $this->command(\sprintf('UID FETCH %s (UID %s)', $set, implode(' ', $items)));
            } catch (CommandFailed $e) {
                // One damaged message must not hide the others: each half apart.
                if (\count($uids) < 2) {
                    continue;
                }
                foreach (array_chunk($uids, max(1, intdiv(\count($uids) + 1, 2))) as $half) {
                    $result += $this->fetch($half, $items);
                }

                return $result;
            }
            foreach ($response->all('FETCH') as $data) {
                $pairs = self::pairs($data[0] ?? []);
                if (isset($pairs['UID'])) {
                    $result[(int) $pairs['UID']] = $pairs;
                }
            }
        }

        return $result;
    }

    /**
     * @param list<int>    $uids
     * @param list<string> $flags system flags (\Seen…) or keywords
     */
    public function store(array $uids, array $flags, bool $add): void
    {
        if ([] === $uids || [] === $flags) {
            return;
        }
        foreach ($flags as $flag) {
            self::assertFlag($flag);
        }
        foreach (self::sequenceSets($uids) as $set) {
            $this->command(\sprintf('UID STORE %s %sFLAGS.SILENT (%s)', $set, $add ? '+' : '-', implode(' ', $flags)));
        }
    }

    /**
     * @param list<int> $uids
     *
     * @return list<int> UIDs in the destination (UIDPLUS), empty if unknown
     */
    public function move(array $uids, string $destination): array
    {
        if ([] === $uids) {
            return [];
        }
        $native = $this->has('MOVE');
        $moved = [];
        foreach (self::sequenceSets($uids) as $set) {
            $response = $this->command(\sprintf('UID %s %s ?', $native ? 'MOVE' : 'COPY', $set), [$destination]);
            // MOVE gives the new UIDs in an untagged response, COPY in the tagged one.
            foreach ([$response, ...$response->untagged] as $line) {
                if (null !== $line->code && 'COPYUID' === strtoupper(self::string($line->code[0] ?? ''))) {
                    array_push($moved, ...self::parseSet(self::string($line->code[3] ?? '')));
                }
            }
        }
        if (!$native) {
            $this->expunge($uids);
        }

        return $moved;
    }

    /**
     * Copies messages, leaving them where they are.
     *
     * @param list<int> $uids
     *
     * @return list<int> UIDs of the copies, when the server tells them (UIDPLUS)
     */
    public function copy(array $uids, string $destination): array
    {
        $copies = [];
        foreach ([] === $uids ? [] : self::sequenceSets($uids) as $set) {
            $response = $this->command(\sprintf('UID COPY %s ?', $set), [$destination]);
            if (null !== $response->code && 'COPYUID' === strtoupper(self::string($response->code[0] ?? ''))) {
                array_push($copies, ...self::parseSet(self::string($response->code[3] ?? '')));
            }
        }

        return $copies;
    }

    /**
     * "4:6,9" → [4, 5, 6, 9], at most 200000 numbers.
     *
     * @return list<int>
     */
    public static function parseSet(string $set): array
    {
        $numbers = [];
        foreach (explode(',', $set) as $range) {
            if (1 !== preg_match('/^(\d{1,10})(?::(\d{1,10}))?$/', $range, $m)) {
                continue;
            }
            [$from, $to] = [(int) $m[1], (int) ($m[2] ?? $m[1])];
            if (abs($to - $from) + \count($numbers) < 200000) {
                array_push($numbers, ...range($from, $to));
            }
        }

        return $numbers;
    }

    /**
     * Storage used and allowed, in bytes (RFC 2087).
     *
     * @return array{used: int, limit: int}|null null when there is no limit
     */
    public function quota(): ?array
    {
        if (!$this->has('QUOTA')) {
            return null;
        }
        foreach ($this->command('GETQUOTAROOT ?', ['INBOX'])->all('QUOTA') as $data) {
            $values = \is_array($data[1] ?? null) ? $data[1] : [];
            for ($i = 0; $i + 2 < \count($values); $i += 3) {
                if ('STORAGE' === strtoupper(self::string($values[$i])) && (int) $values[$i + 2] > 0) {
                    return ['used' => (int) $values[$i + 1] * 1024, 'limit' => (int) $values[$i + 2] * 1024];
                }
            }
        }

        return null;
    }

    /**
     * Deletes messages for good (UID EXPUNGE only touches the given ones).
     *
     * @param list<int> $uids
     */
    public function expunge(array $uids): void
    {
        if ([] === $uids) {
            return;
        }
        $this->store($uids, ['\\Deleted'], true);
        if ($this->has('UIDPLUS')) {
            foreach (self::sequenceSets($uids) as $set) {
                $this->command('UID EXPUNGE '.$set);
            }
        } else {
            $this->command('EXPUNGE');
        }
    }

    /**
     * @param list<string> $flags
     *
     * @return int|null UID of the new message (UIDPLUS), null if unknown
     */
    public function append(string $path, string $message, array $flags = [], ?\DateTimeInterface $date = null): ?int
    {
        foreach ($flags as $flag) {
            self::assertFlag($flag);
        }
        $command = 'APPEND ? ('.implode(' ', $flags).')';
        $values = [$path];
        if (null !== $date) {
            $command .= ' ?';
            $values[] = $date->format('d-M-Y H:i:s O');
        }
        $command .= ' ?';
        $values[] = new Literal($message);
        $response = $this->command($command, $values);
        if (\is_array($response->code) && 'APPENDUID' === strtoupper((string) ($response->code[0] ?? ''))) {
            return (int) $response->code[2];
        }

        return null;
    }

    public function createMailbox(string $path): void
    {
        $this->command('CREATE ?', [$path]);
        $this->command('SUBSCRIBE ?', [$path]);
    }

    public function renameMailbox(string $from, string $to): void
    {
        $this->command('RENAME ? ?', [$from, $to]);
        $this->command('SUBSCRIBE ?', [$to]);
        if ($this->selected === $from) {
            $this->selected = null;
        }
    }

    public function deleteMailbox(string $path): void
    {
        if ($this->selected === $path) {
            $this->command('UNSELECT');
            $this->selected = null;
        }
        $this->command('DELETE ?', [$path]);
    }

    /**
     * Sends a command and reads the response up to its tagged status line.
     * Each "?" in the command is replaced by the next value, quoted or sent
     * as a literal.
     *
     * @param list<string|Literal> $values
     *
     * @throws ImapException CommandFailed when the server answers NO or BAD
     */
    public function command(string $command, array $values = []): Response
    {
        $tag = 'A'.str_pad((string) ++$this->tagCounter, 4, '0', \STR_PAD_LEFT);
        $parts = explode('?', $command);
        if (\count($parts) - 1 !== \count($values)) {
            throw new \LogicException('Number of values does not match the placeholders.');
        }
        $line = $tag.' '.array_shift($parts);
        foreach ($values as $i => $value) {
            $literal = $value instanceof Literal ? $value->bytes : $value;
            if (!$value instanceof Literal && self::canQuote($value)) {
                $line .= '"'.addcslashes($value, '"\\').'"';
            } else {
                if (str_contains($literal, "\0")) {
                    throw new \InvalidArgumentException('NUL bytes cannot be sent to the server.');
                }
                $plus = $this->hasCached('LITERAL+');
                $this->write($line.'{'.\strlen($literal).($plus ? '+' : '')."}\r\n");
                if (!$plus) {
                    $continuation = $this->readResponse();
                    if ('+' !== $continuation->tag) {
                        throw CommandFailed::from($continuation, $command);
                    }
                }
                $this->write($literal);
                $line = '';
            }
            $line .= $parts[$i];
        }
        $this->write($line."\r\n");

        $untagged = [];
        while (true) {
            $response = $this->readResponse();
            if ('*' === $response->tag) {
                $untagged[] = $response;
                if ('BYE' === $response->type && !str_starts_with($command, 'LOGOUT')) {
                    throw new ConnectionFailed('The server closed the connection: '.$response->text);
                }
                continue;
            }
            if ('+' === $response->tag) {
                continue;
            }
            if ($response->tag !== $tag) {
                throw new ProtocolError(\sprintf('Unexpected tag "%s".', $response->tag));
            }
            $response->untagged = $untagged;
            if ('OK' !== $response->status) {
                if ('SELECT' === strtok($command, ' ') || 'EXAMINE' === strtok($command, ' ')) {
                    $this->selected = null;
                }
                throw CommandFailed::from($response, $command);
            }

            return $response;
        }
    }

    // ---- Reading -----------------------------------------------------------

    private function readResponse(): Response
    {
        $tag = $this->readAtom();
        $this->expect(' ');
        if ('+' === $tag) {
            return new Response('+', null, 'CONTINUATION', null, null, $this->readRestOfLine(), []);
        }
        $word = $this->readAtom();
        $status = strtoupper($word);
        if (\in_array($status, ['OK', 'NO', 'BAD', 'BYE', 'PREAUTH'], true)) {
            [$code, $text] = $this->readStatusText();

            return new Response($tag, $status, $status, null, $code, $text, []);
        }
        if (ctype_digit($word)) {
            // "* 12 EXISTS", "* 12 FETCH (...)"
            $this->expect(' ');
            $type = strtoupper($this->readAtom());

            return new Response($tag, null, $type, (int) $word, null, '', $this->readValuesToEol());
        }

        return new Response($tag, null, $status, null, null, '', $this->readValuesToEol());
    }

    /**
     * @return array{0: list<mixed>|null, 1: string}
     */
    private function readStatusText(): array
    {
        if ("\r\n" === $this->peek(2)) {
            $this->take(2);

            return [null, ''];
        }
        $this->expect(' ');
        $code = null;
        if ('[' === $this->peek(1)) {
            $this->take(1);
            $code = [];
            while (']' !== $this->peek(1)) {
                if (' ' === $this->peek(1)) {
                    $this->take(1);
                    continue;
                }
                $code[] = $this->readValue(inCode: true);
            }
            $this->take(1);
            if (' ' === $this->peek(1)) {
                $this->take(1);
            }
        }

        return [$code, $this->readRestOfLine()];
    }

    /**
     * @return list<mixed>
     */
    private function readValuesToEol(): array
    {
        $values = [];
        while (true) {
            $next = $this->peek(1);
            if ("\r" === $next) {
                $this->expect("\r\n");

                return $values;
            }
            if (' ' === $next) {
                $this->take(1);
                continue;
            }
            $values[] = $this->readValue();
        }
    }

    private function readValue(bool $inCode = false): mixed
    {
        $c = $this->peek(1);
        if ('(' === $c) {
            $this->take(1);
            $list = [];
            while (')' !== $this->peek(1)) {
                if (' ' === $this->peek(1)) {
                    $this->take(1);
                    continue;
                }
                $list[] = $this->readValue($inCode);
            }
            $this->take(1);

            return $list;
        }
        if ('"' === $c) {
            return $this->readQuoted();
        }
        if ('{' === $c) {
            return $this->readLiteral();
        }
        $atom = $this->readAtom($inCode);

        return 'NIL' === strtoupper($atom) ? null : $atom;
    }

    private function readQuoted(): string
    {
        $this->take(1);
        $value = '';
        while (true) {
            $c = $this->take(1);
            if ('\\' === $c) {
                $value .= $this->take(1);
            } elseif ('"' === $c) {
                return $value;
            } elseif ("\r" === $c || "\n" === $c) {
                throw new ProtocolError('Line break in a quoted string.');
            } else {
                $value .= $c;
            }
        }
    }

    private function readLiteral(): string
    {
        $this->take(1);
        $digits = '';
        while (ctype_digit($c = $this->take(1))) {
            $digits .= $c;
        }
        if ('+' === $c) {
            $c = $this->take(1);
        }
        if ('}' !== $c || '' === $digits || (int) $digits > self::MAX_LITERAL) {
            throw new ProtocolError('Malformed literal.');
        }
        $this->expect("\r\n");

        return $this->take((int) $digits);
    }

    /**
     * An atom, including BODY[...]<...> sections whose brackets may hold
     * spaces and parentheses.
     */
    private function readAtom(bool $inCode = false): string
    {
        $atom = '';
        $depth = 0;
        while (true) {
            $c = $this->peek(1);
            if (0 === $depth && (' ' === $c || "\r" === $c || ')' === $c || '(' === $c || ($inCode && ']' === $c))) {
                break;
            }
            if ('[' === $c) {
                ++$depth;
            } elseif (']' === $c) {
                --$depth;
            } elseif ("\r" === $c) {
                throw new ProtocolError('Unterminated section.');
            }
            $atom .= $this->take(1);
        }

        return $atom;
    }

    private function readRestOfLine(): string
    {
        $line = '';
        while ("\r\n" !== $this->peek(2)) {
            $line .= $this->take(1);
        }
        $this->take(2);

        return $line;
    }

    private function expect(string $expected): void
    {
        $actual = $this->take(\strlen($expected));
        if ($actual !== $expected) {
            throw new ProtocolError(\sprintf('Expected "%s", got "%s".', addcslashes($expected, "\r\n"), addcslashes($actual, "\r\n")));
        }
    }

    /** @phpstan-impure the buffer moves on */
    private function peek(int $length): string
    {
        $this->fill($length);

        return substr($this->buffer, 0, $length);
    }

    /** @phpstan-impure */
    private function take(int $length): string
    {
        $this->fill($length);
        $out = substr($this->buffer, 0, $length);
        $this->buffer = substr($this->buffer, $length);

        return $out;
    }

    private function fill(int $length): void
    {
        while (\strlen($this->buffer) < $length) {
            $chunk = fread($this->stream, max(8192, $length - \strlen($this->buffer)));
            if (false === $chunk || '' === $chunk) {
                $meta = stream_get_meta_data($this->stream);
                throw new ConnectionFailed($meta['timed_out'] ? 'The mail server did not answer in time.' : 'The mail server closed the connection.');
            }
            $this->buffer .= $chunk;
        }
    }

    private function write(string $data): void
    {
        for ($written = 0; $written < \strlen($data); $written += $n) {
            $n = fwrite($this->stream, substr($data, $written));
            if (false === $n || 0 === $n) {
                throw new ConnectionFailed('Cannot write to the mail server.');
            }
        }
    }

    // ---- Helpers -------------------------------------------------------------

    private function hasCached(string $capability): bool
    {
        return isset($this->capabilities[$capability]);
    }

    /** @param list<mixed>|null $code */
    private function parseCapabilityCode(?array $code): void
    {
        if (null !== $code && 'CAPABILITY' === strtoupper((string) ($code[0] ?? ''))) {
            $this->parseCapabilities(\array_slice($code, 1));
        }
    }

    /**
     * @param list<mixed> $words
     */
    private function parseCapabilities(array $words): void
    {
        $this->capabilities = [];
        foreach ($words as $word) {
            if (\is_string($word)) {
                $this->capabilities[strtoupper($word)] = true;
            }
        }
    }

    /**
     * Safe as a quoted string: printable ASCII only (no CR, LF, NUL, 8-bit).
     */
    private static function canQuote(string $value): bool
    {
        return 1 === preg_match('/^[\x20-\x7e]*$/', $value) && \strlen($value) < 1024;
    }

    /**
     * System flag or keyword atom, nothing else (flags are written as atoms).
     */
    private static function assertFlag(string $flag): void
    {
        if (1 !== preg_match('/^(\\\\(Seen|Answered|Flagged|Deleted|Draft)|\$?[A-Za-z0-9_.\-]{1,64})$/', $flag)) {
            throw new \InvalidArgumentException(\sprintf('Invalid flag "%s".', $flag));
        }
    }

    /**
     * The same UIDs in several sets: servers limit the length of a command.
     *
     * @param list<int> $uids
     *
     * @return list<string>
     */
    private static function sequenceSets(array $uids): array
    {
        sort($uids);

        return array_map(self::sequenceSet(...), array_chunk($uids, 2000));
    }

    /**
     * @param list<int> $uids
     */
    public static function sequenceSet(array $uids): string
    {
        $uids = array_values(array_unique(array_map(intval(...), $uids)));
        foreach ($uids as $uid) {
            if ($uid < 1) {
                throw new \InvalidArgumentException('UIDs are positive integers.');
            }
        }
        sort($uids);
        $ranges = [];
        $start = $previous = null;
        foreach ([...$uids, null] as $uid) {
            if (null !== $previous && $previous + 1 !== $uid) {
                $ranges[] = $start === $previous ? (string) $start : $start.':'.$previous;
                $start = null;
            }
            $start ??= $uid;
            $previous = $uid;
        }

        return implode(',', $ranges);
    }

    /**
     * ("A" 1 "B" 2) → ['A' => 1, 'B' => 2], keys upper-cased; FETCH keys
     * lose their .PEEK.
     *
     * @param list<mixed> $list
     *
     * @return array<string, mixed>
     */
    public static function pairs(array $list): array
    {
        $pairs = [];
        for ($i = 0; $i + 1 < \count($list); $i += 2) {
            $pairs[strtoupper(str_replace('.PEEK', '', (string) $list[$i]))] = $list[$i + 1];
        }

        return $pairs;
    }

    /**
     * @return list<string>
     */
    public static function strings(mixed $values): array
    {
        return array_map(self::string(...), array_values((array) $values));
    }

    public static function string(mixed $value): string
    {
        return \is_string($value) ? $value : '';
    }
}
