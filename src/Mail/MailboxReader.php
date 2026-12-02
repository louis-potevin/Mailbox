<?php

declare(strict_types=1);

namespace App\Mail;

use App\Calendar\IcsParser;
use App\Calendar\Invitation;
use App\Compose\ReadReceipt;
use App\Imap\BodyPart;
use App\Imap\Exception\CommandFailed;
use App\Imap\ImapClient;
use App\Imap\SearchCriteria;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use ZBateson\MailMimeParser\Header\AddressHeader;
use ZBateson\MailMimeParser\Header\DateHeader;
use ZBateson\MailMimeParser\IMessage;
use ZBateson\MailMimeParser\Message;
use ZBateson\MailMimeParser\Message\IMessagePart;

/**
 * Reads folders, message lists and messages of the signed-in mailbox.
 */
final class MailboxReader
{
    public const int PER_PAGE = 50;

    /** Sidebar order of the special folders (RFC 6154), after the inbox. */
    private const array SPECIAL_ORDER = ['\\Drafts', '\\Sent', '\\Archive', '\\Junk', '\\Trash'];

    /** Inline images embedded as data: URIs up to this size. */
    private const MAX_INLINE_IMAGE = 2 * 1024 * 1024;

    private const string LIST_HEADERS = 'BODY.PEEK[HEADER.FIELDS (DATE FROM TO CC SUBJECT)]';

    /** @var list<FolderView>|null */
    private ?array $folders = null;

    public function __construct(
        private readonly MailboxSession $mailbox,
        private readonly MailHtmlSanitizer $sanitizer,
        private readonly \App\Security\VirusScanner $scanner,
        #[Autowire(param: 'mailbox.hostname')] private readonly string $hostname,
        #[Autowire(env: 'MAILBOX_TIMEZONE')] private readonly string $timezone = 'UTC',
    ) {
    }

    /**
     * @return list<FolderView> inbox first, then special folders, then the
     *                          others as a tree, by name
     */
    public function folders(): array
    {
        if (null !== $this->folders) {
            return $this->folders;
        }
        $folders = [];
        foreach ($this->mailbox->client()->listMailboxes() as $mailbox) {
            if ($mailbox->hasFlag('\\Noselect') || $mailbox->hasFlag('\\NonExistent')) {
                continue;
            }
            $depth = '' === $mailbox->delimiter ? 0 : substr_count($mailbox->path, $mailbox->delimiter);
            $folders[] = new FolderView(
                path: $mailbox->path,
                name: self::folderName($mailbox->path, $mailbox->delimiter),
                specialUse: self::specialUse($mailbox->flags),
                total: $mailbox->messages,
                unseen: $mailbox->unseen,
                depth: $depth,
                delimiter: $mailbox->delimiter ?: '/',
            );
        }

        // Special folders first; the others sorted by full path, so that a
        // child follows its parent.
        usort($folders, static fn (FolderView $a, FolderView $b): int => [self::rank($a), mb_strtolower($a->fullName())] <=> [self::rank($b), mb_strtolower($b->fullName())]);

        return $this->folders = $folders;
    }

    public function folder(string $path): ?FolderView
    {
        foreach ($this->folders() as $folder) {
            if ($folder->path === $path) {
                return $folder;
            }
        }

        return null;
    }

    public function special(string $specialUse): ?FolderView
    {
        foreach ($this->folders() as $folder) {
            if ($folder->specialUse === $specialUse || ('INBOX' === $specialUse && $folder->isInbox())) {
                return $folder;
            }
        }

        return null;
    }

    /**
     * A page of messages, newest first.
     *
     * @throws \InvalidArgumentException when the folder does not exist
     */
    public function page(string $folderPath, int $page, ?SearchCriteria $criteria = null, bool $conversations = false, int $perPage = self::PER_PAGE): MessagePage
    {
        $client = $this->select($folderPath);
        $criteria ??= SearchCriteria::all();
        $groups = $conversations ? $client->threads($criteria) : array_map(static fn (int $uid): array => [$uid], $client->searchUids($criteria));
        $total = \count($groups);
        $page = max(1, min($page, max(1, (int) ceil($total / $perPage))));
        $groups = \array_slice($groups, ($page - 1) * $perPage, $perPage);

        $byUid = [];
        foreach ($this->summaries($client, array_merge(...$groups ?: [[]]), $folderPath) as $summary) {
            $byUid[$summary->uid] = $summary;
        }
        $lines = [];
        foreach ($groups as $uids) {
            $messages = array_values(array_filter(array_map(static fn (int $uid) => $byUid[$uid] ?? null, $uids)));
            usort($messages, static fn (MessageSummary $a, MessageSummary $b): int => $a->date <=> $b->date);
            if ([] !== $messages) {
                $lines[] = MessageSummary::conversation($messages);
            }
        }

        return new MessagePage($lines, $page, $perPage, $total);
    }

    /**
     * Searches every folder except Junk and Trash: starred messages, a
     * label, or a search "everywhere". Newest first, at most $limit.
     */
    public function searchEverywhere(SearchCriteria $criteria, int $limit = 100): MessagePage
    {
        $client = $this->mailbox->client();
        $found = [];
        $total = 0;
        foreach ($this->folders() as $folder) {
            if ($folder->is('\\Junk') || $folder->is('\\Trash') || 0 === $folder->total) {
                continue;
            }
            $client->select($folder->path);
            $uids = $client->searchUids($criteria);
            $total += \count($uids);
            array_push($found, ...$this->summaries($client, \array_slice($uids, 0, $limit), $folder->path));
        }
        usort($found, static fn (MessageSummary $a, MessageSummary $b): int => $b->date <=> $a->date);

        return new MessagePage(\array_slice($found, 0, $limit), 1, $limit, min($total, $limit));
    }

    /**
     * The latest messages from or to an address, in every folder but Junk and
     * Trash: what one exchanged with a contact.
     *
     * @return list<MessageSummary>
     */
    public function latestWith(string $address, int $limit = 5): array
    {
        $criteria = SearchCriteria::either(SearchCriteria::all()->text('FROM', $address), SearchCriteria::either(SearchCriteria::all()->text('TO', $address), SearchCriteria::all()->text('CC', $address)));
        $client = $this->mailbox->client();
        $found = [];
        foreach ($this->folders() as $folder) {
            if ($folder->is('\\Junk') || $folder->is('\\Trash') || $folder->is('\\Drafts') || 0 === $folder->total) {
                continue;
            }
            $client->select($folder->path);
            $uids = $client->searchUids($criteria);
            array_push($found, ...$this->summaries($client, \array_slice($uids, -$limit), $folder->path));
        }
        usort($found, static fn (MessageSummary $a, MessageSummary $b): int => $b->date <=> $a->date);

        return \array_slice($found, 0, $limit);
    }

    /**
     * Summaries of the given messages, in the given order.
     *
     * @param list<int> $uids
     *
     * @return list<MessageSummary>
     */
    public function summaries(ImapClient $client, array $uids, string $folderPath): array
    {
        $withPreview = $client->has('PREVIEW');
        $items = ['FLAGS', 'INTERNALDATE', 'RFC822.SIZE', 'BODYSTRUCTURE', self::LIST_HEADERS];
        if ($withPreview) {
            $items[] = 'PREVIEW';
        }
        $rows = $client->fetch($uids, $items);

        $previews = $withPreview ? [] : $this->previews($client, $rows);
        $summaries = [];
        foreach ($uids as $uid) {
            if (!isset($rows[$uid])) {
                continue;
            }
            $row = $rows[$uid];
            $headers = Message::from((string) ($row['BODY[HEADER.FIELDS (DATE FROM TO CC SUBJECT)]'] ?? ''), false);
            $flags = ImapClient::strings($row['FLAGS'] ?? []);
            $structure = \is_array($row['BODYSTRUCTURE'] ?? null) ? BodyPart::parse($row['BODYSTRUCTURE']) : null;
            $from = self::addresses($headers, 'From')[0] ?? new Address('');

            $summaries[] = new MessageSummary(
                uid: $uid,
                subject: trim((string) $headers->getHeaderValue('Subject')),
                from: $from,
                to: self::addresses($headers, 'To'),
                date: self::date($headers) ?? self::internalDate((string) ($row['INTERNALDATE'] ?? '')),
                preview: self::cleanPreview($withPreview ? (string) ($row['PREVIEW'] ?? '') : ($previews[$uid] ?? '')),
                seen: self::hasFlag($flags, '\\Seen'),
                flagged: self::hasFlag($flags, '\\Flagged'),
                answered: self::hasFlag($flags, '\\Answered'),
                draft: self::hasFlag($flags, '\\Draft'),
                hasAttachments: null !== $structure && [] !== $structure->attachments(),
                size: (int) ($row['RFC822.SIZE'] ?? 0),
                keywords: self::keywords($flags),
                folder: $folderPath,
            );
        }

        return $summaries;
    }

    /**
     * A message attached to another (a forward as attachment), to be read
     * as it is: its headers, and its body made safe, without remote images.
     *
     * @return array{subject: string, from: list<Address>, to: list<Address>, date: ?\DateTimeImmutable, html: string, isHtml: bool}
     */
    public function attached(string $raw): array
    {
        $message = Message::from($raw, false);
        [, $inline] = self::splitAttachments($message);
        $html = $message->getHtmlContent();
        $isHtml = null !== $html;
        $html = null !== $html
            ? $this->sanitizer->sanitize(self::embedInlineImages($html, $inline), false)
            : '<pre style="white-space: pre-wrap; font: inherit">'.htmlspecialchars((string) $message->getTextContent()).'</pre>';

        return [
            'subject' => trim((string) $message->getHeaderValue('Subject')),
            'from' => self::addresses($message, 'From'),
            'to' => self::addresses($message, 'To'),
            'date' => self::date($message),
            'html' => $html,
            'isHtml' => $isHtml,
        ];
    }

    /**
     * Opens a message, and marks it as read unless asked not to.
     *
     * @throws \InvalidArgumentException when the folder or message does not exist
     */
    public function message(string $folderPath, int $uid, bool $allowRemoteImages, bool $markRead = true): MessageView
    {
        [$client, $raw, $flags] = $this->raw($folderPath, $uid);
        if ($markRead && !self::hasFlag($flags, '\\Seen')) {
            $client->store([$uid], ['\\Seen'], true);
            $flags[] = '\\Seen';
        }
        $message = Message::from($raw, false);

        [$parts, $inline] = self::splitAttachments($message);
        $attachments = array_map($this->checkedAttachment(...), $parts, array_keys($parts));
        $html = $message->getHtmlContent();
        if (null !== $html) {
            $html = self::embedInlineImages($html, $inline);
        }

        return new MessageView(
            uid: $uid,
            folderPath: $folderPath,
            subject: trim((string) $message->getHeaderValue('Subject')),
            from: self::addresses($message, 'From'),
            to: self::addresses($message, 'To'),
            cc: self::addresses($message, 'Cc'),
            replyTo: self::addresses($message, 'Reply-To'),
            date: self::date($message),
            html: null === $html ? null : $this->sanitizer->sanitize($html, $allowRemoteImages),
            text: (string) $message->getTextContent(),
            hasBlockedImages: null !== $html && !$allowRemoteImages && $this->sanitizer->hasRemoteImages($html),
            flagged: self::hasFlag($flags, '\\Flagged'),
            seen: self::hasFlag($flags, '\\Seen'),
            attachments: $attachments,
            keywords: self::keywords($flags),
            messageId: self::messageId((string) $message->getHeader('Message-ID')?->getRawValue()),
            // getHeaderValue() would only return the first identifier.
            references: self::messageIds((string) $message->getHeader('References')?->getRawValue()),
            draft: self::hasFlag($flags, '\\Draft'),
            authentication: $this->authentication($message),
            unsubscribe: self::unsubscribe((string) $message->getHeader('List-Unsubscribe')?->getRawValue()),
            invitation: $this->invitation($message, $parts),
            oneClickUnsubscribe: 1 === preg_match('/^\s*List-Unsubscribe\s*=\s*One-Click\s*$/i', (string) $message->getHeaderValue('List-Unsubscribe-Post'))
                && str_starts_with(strtolower((string) self::unsubscribe((string) $message->getHeader('List-Unsubscribe')?->getRawValue())), 'https://'),
            receiptTo: ReadReceipt::asked((string) $message->getHeader('Disposition-Notification-To')?->getRawValue(), array_map(static fn (Address $a): string => $a->address, self::addresses($message, 'From'))),
        );
    }

    /**
     * The event of an invitation: a text/calendar part, often an alternative
     * to the text, sometimes an .ics attachment.
     *
     * @param list<IMessagePart> $attachments
     */
    private function invitation(IMessage $message, array $attachments): ?Invitation
    {
        foreach ([...$message->getAllPartsByMimeType('text/calendar'), ...$message->getAllPartsByMimeType('application/ics'), ...$attachments] as $part) {
            $type = strtolower((string) $part->getContentType());
            if (!\in_array($type, ['text/calendar', 'application/ics'], true) && !str_ends_with(strtolower((string) $part->getFilename()), '.ics')) {
                continue;
            }
            $index = array_search($part, $attachments, true);
            $invitation = IcsParser::parse((string) $part->getContent(), $this->timezone, false === $index ? null : $index);
            if (null !== $invitation) {
                return $invitation;
            }
        }

        return null;
    }

    /**
     * Messages that reached the inbox after a UID, and the last UID.
     *
     * @return array{int, list<MessageSummary>}
     */
    public function arrivals(int $since): array
    {
        $client = $this->select('INBOX');
        $last = max(0, $client->select('INBOX')->uidNext - 1);
        if ($since < 1 || $last <= $since) {
            return [$last, []];
        }
        $uids = array_filter(range(max($since + 1, $last - 20), $last), static fn (int $uid): bool => $uid > $since);

        // Messages moved back to the inbox get a new UID but keep their date.
        $limit = new \DateTimeImmutable('-1 hour');
        $recent = array_keys(array_filter(
            $client->fetch(array_values($uids), ['INTERNALDATE']),
            static fn (array $row): bool => self::internalDate((string) ($row['INTERNALDATE'] ?? '')) > $limit,
        ));

        return [$last, array_values(array_filter($this->summaries($client, $recent, 'INBOX'), static fn (MessageSummary $m): bool => !$m->seen))];
    }

    /**
     * @return array{used: int, limit: int}|null
     */
    public function quota(): ?array
    {
        return $this->mailbox->client()->quota();
    }

    /**
     * @param list<int> $uids
     */
    public function markSeen(string $folderPath, array $uids): void
    {
        if ([] !== $uids) {
            $this->select($folderPath)->store($uids, ['\\Seen'], true);
            $this->folders = null;
        }
    }

    /**
     * An attachment's content, decoded.
     *
     * @return array{filename: string, mimeType: string, content: string}
     *
     * @throws \InvalidArgumentException when it does not exist
     */
    public function attachment(string $folderPath, int $uid, int $index): array
    {
        [, $raw] = $this->raw($folderPath, $uid);
        [$parts] = self::splitAttachments(Message::from($raw, false));
        $part = $parts[$index] ?? null;
        if (null === $part) {
            throw new \InvalidArgumentException('No such attachment.');
        }

        // The file's own bytes: getContent() would re-encode a text file to UTF-8 from a guessed charset.
        $bytes = self::bytes($part);

        return [
            'filename' => self::filename($part, $index),
            'mimeType' => Attachment::typeOf((string) $part->getContentType('application/octet-stream'), $bytes),
            'content' => $bytes,
        ];
    }

    /** The iCalendar text of a message's event, to add it to a calendar. */
    public function calendar(string $folderPath, int $uid): ?string
    {
        $message = Message::from($this->raw($folderPath, $uid)[1], false);
        $part = $message->getPartByMimeType('text/calendar') ?? $message->getPartByMimeType('application/ics');

        return $part?->getContent();
    }

    /**
     * The original message, for "show original" and forwarding as attachment.
     */
    public function source(string $folderPath, int $uid): string
    {
        return $this->raw($folderPath, $uid)[1];
    }

    /**
     * Messages of the same conversation in a folder (by References and
     * subject), oldest first. Used to show a thread in the reading pane.
     *
     * @return list<MessageSummary>
     */
    public function conversation(string $folderPath, MessageView $message): array
    {
        $ids = array_values(array_unique(array_filter([...$message->references, $message->messageId])));
        if ([] === $ids) {
            return [];
        }
        // The folder of the message, and both sides of an exchange.
        $folders = array_unique(array_filter([$folderPath, 'INBOX', $this->special('\\Sent')?->path]));
        if ($this->folder($folderPath)?->is('\\Trash') || $this->folder($folderPath)?->is('\\Junk')) {
            $folders = [$folderPath];
        }
        $client = $this->mailbox->client();
        $found = [];
        $known = [];
        foreach ($folders as $path) {
            $client->select($path);
            $uids = [];
            foreach (\array_slice($ids, -10) as $id) {
                array_push($uids, ...$client->searchUids(SearchCriteria::all()->header('Message-ID', '<'.$id.'>')));
                array_push($uids, ...$client->searchUids(SearchCriteria::all()->header('References', '<'.$id.'>')));
            }
            $uids = array_values(array_unique($uids));
            // What one sent to oneself is in two folders: once is enough.
            $key = 'BODY[HEADER.FIELDS (MESSAGE-ID)]';
            $own = [];
            foreach ([] === $uids ? [] : $client->fetch($uids, ['BODY.PEEK[HEADER.FIELDS (MESSAGE-ID)]']) as $uid => $row) {
                $id = \is_scalar($row[$key] ?? null) ? trim((string) $row[$key]) : '';
                if ('' === $id || !isset($known[$id]) || $path === $folderPath && $uid === $message->uid) {
                    $own[] = (int) $uid;
                    $known[$id] = true;
                }
            }
            array_push($found, ...$this->summaries($client, $own, $path));
        }
        $client->select($folderPath);
        if (\count($found) < 2) {
            return [];
        }
        usort($found, static fn (MessageSummary $a, MessageSummary $b): int => $a->date <=> $b->date);

        return $found;
    }

    /**
     * @return array{0: ImapClient, 1: string, 2: list<string>}
     */
    private function raw(string $folderPath, int $uid): array
    {
        $client = $this->select($folderPath);
        $row = $client->fetch([$uid], ['FLAGS', 'BODY.PEEK[]'])[$uid] ?? null;
        if (null === $row || !isset($row['BODY[]'])) {
            throw new \InvalidArgumentException(\sprintf('No message %d in "%s".', $uid, $folderPath));
        }

        return [$client, (string) $row['BODY[]'], ImapClient::strings($row['FLAGS'] ?? [])];
    }

    private function select(string $folderPath): ImapClient
    {
        $client = $this->mailbox->client();
        try {
            $client->select($folderPath);
        } catch (CommandFailed $e) {
            throw new \InvalidArgumentException(\sprintf('Unknown folder "%s".', $folderPath), 0, $e);
        }

        return $client;
    }

    /**
     * Preview text without the PREVIEW extension: the start of the first
     * text part, fetched partially.
     *
     * @param array<int, array<string, mixed>> $rows
     *
     * @return array<int, string>
     */
    private function previews(ImapClient $client, array $rows): array
    {
        $bySection = [];
        $parts = [];
        foreach ($rows as $uid => $row) {
            if (!\is_array($row['BODYSTRUCTURE'] ?? null)) {
                continue;
            }
            $structure = BodyPart::parse($row['BODYSTRUCTURE']);
            $part = $structure->findText('plain') ?? $structure->findText('html');
            if (null !== $part) {
                $bySection[$part->section][] = $uid;
                $parts[$uid] = $part;
            }
        }
        $previews = [];
        foreach ($bySection as $section => $uids) {
            $key = \sprintf('BODY[%s]<0>', $section);
            foreach ($client->fetch($uids, [\sprintf('BODY.PEEK[%s]<0.2048>', $section)]) as $uid => $row) {
                $part = $parts[$uid];
                $bytes = (string) ($row[$key] ?? '');
                // A partial fetch may cut base64 mid-group: keep whole groups.
                $base64 = preg_replace('/\s+/', '', $bytes) ?? '';
                $text = match ($part->encoding) {
                    'base64' => base64_decode(substr($base64, 0, 4 * intdiv(\strlen($base64), 4))),
                    'quoted-printable' => quoted_printable_decode($bytes),
                    default => $bytes,
                };
                if (null !== $part->charset && 0 !== strcasecmp($part->charset, 'utf-8')) {
                    $text = @mb_convert_encoding($text, 'UTF-8', $part->charset) ?: $text;
                }
                $previews[$uid] = 'html' === $part->subtype ? html_entity_decode(strip_tags((string) preg_replace(['#<(style|script)\b.*?</\1>#is', '#<(?:/?(?:p|div|li|tr|td|h[1-6]|blockquote)|br)\b[^>]*>#i'], ['', ' '], $text)), \ENT_QUOTES | \ENT_HTML5, 'UTF-8') : $text;
            }
        }

        return $previews;
    }

    /**
     * @return array{0: list<IMessagePart>, 1: array<string, IMessagePart>} attachments, inline parts by Content-ID
     */
    private static function splitAttachments(IMessage $message): array
    {
        $html = (string) $message->getHtmlContent();
        $attachments = [];
        $inline = [];
        foreach ($message->getAllAttachmentParts() as $part) {
            $cid = trim((string) $part->getContentId(), '<>');
            if ('' !== $cid && str_contains($html, 'cid:'.$cid)) {
                $inline[$cid] = $part;
                continue;
            }
            // The event of an invitation, sent beside the text: shown as an event, not a file.
            if ('text/calendar' === strtolower((string) $part->getContentType()) && null === $part->getFilename()) {
                continue;
            }
            $attachments[] = $part;
        }

        return [$attachments, $inline];
    }

    private static function bytes(IMessagePart $part): string
    {
        return (string) $part->getBinaryContentStream()?->getContents();
    }

    /** An attachment as listed under a message, after a look by the virus scanner. */
    private function checkedAttachment(IMessagePart $part, int $index): Attachment
    {
        $bytes = self::bytes($part);
        try {
            $virus = $this->scanner->scan($bytes);
            $checked = $this->scanner->enabled();
        } catch (\App\Security\ScannerUnavailable) {
            [$virus, $checked] = [null, false];
        }

        return new Attachment(
            index: $index,
            filename: self::filename($part, $index),
            mimeType: Attachment::typeOf((string) $part->getContentType('application/octet-stream'), $bytes),
            size: \strlen($bytes),
            virus: $virus,
            checked: $checked,
        );
    }

    /**
     * Images referenced by "cid:" become data: URIs, which the reading
     * pane's Content Security Policy allows.
     *
     * @param array<string, IMessagePart> $inline
     */
    private static function embedInlineImages(string $html, array $inline): string
    {
        foreach ($inline as $cid => $part) {
            $type = strtolower((string) $part->getContentType());
            $content = (string) $part->getContent();
            if (!\in_array($type, ['image/png', 'image/jpeg', 'image/gif', 'image/webp'], true) || \strlen($content) > self::MAX_INLINE_IMAGE) {
                continue;
            }
            $html = str_replace('cid:'.$cid, 'data:'.$type.';base64,'.base64_encode($content), $html);
        }

        return $html;
    }

    private static function filename(IMessagePart $part, int $index): string
    {
        $name = trim((string) $part->getFilename());
        // No paths, no control characters: the name ends up in a header.
        $name = preg_replace('/[\x00-\x1f\x7f\/\\\\]+/u', '_', basename(str_replace('\\', '/', $name))) ?? '';

        if ('' === $name && 'message/rfc822' === strtolower((string) $part->getContentType())) {
            // A forwarded message: named after its subject.
            $name = self::subjectOf((string) $part->getContent()) ?: 'message';
            $name = mb_substr(trim(preg_replace('/[\x00-\x1f\x7f\/\\\\:*?"<>|]+/u', ' ', $name) ?? ''), 0, 120).'.eml';
        }

        return '' === $name ? \sprintf('attachment-%d', $index + 1) : mb_substr($name, 0, 200);
    }

    /** The subject of a raw message, read from its headers only. */
    public static function subjectOf(string $raw): string
    {
        $head = preg_split('/\r?\n\r?\n/', substr($raw, 0, 65536), 2)[0] ?? '';
        if (1 !== preg_match('/^Subject:[ \t]*(.*(?:\r?\n[ \t].*)*)/mi', $head, $m)) {
            return '';
        }
        $subject = iconv_mime_decode(preg_replace('/\r?\n[ \t]+/', ' ', $m[1]) ?? '', \ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');

        return trim(false === $subject ? $m[1] : $subject);
    }

    /**
     * @return list<Address>
     */
    private static function addresses(IMessage $message, string $header): array
    {
        $field = $message->getHeader($header);
        if (!$field instanceof AddressHeader) {
            return [];
        }
        $out = [];
        foreach ($field->getAddresses() as $address) {
            $email = trim((string) $address->getEmail());
            if ('' !== $email) {
                $out[] = new Address($email, trim((string) $address->getName(), " \t\"'"));
            }
        }

        return $out;
    }

    private static function date(IMessage $message): ?\DateTimeImmutable
    {
        $header = $message->getHeader('Date');
        $date = $header instanceof DateHeader ? $header->getDateTime() : null;

        return $date instanceof \DateTimeInterface ? \DateTimeImmutable::createFromInterface($date) : null;
    }

    private static function internalDate(string $value): ?\DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('d-M-Y H:i:s O', trim($value));

        return false === $date ? null : $date;
    }

    private static function cleanPreview(string $text): string
    {
        // Quoted replies and signatures add nothing to a preview.
        $text = preg_replace('/^>.*$/m', '', $text) ?? $text;

        return mb_substr(trim(preg_replace('/\s+/u', ' ', $text) ?? ''), 0, 200);
    }

    /**
     * @param list<string> $flags
     */
    private static function hasFlag(array $flags, string $flag): bool
    {
        return array_any($flags, static fn (string $own): bool => 0 === strcasecmp($own, $flag));
    }

    /**
     * @param list<string> $flags
     *
     * @return list<string>
     */
    private static function keywords(array $flags): array
    {
        return array_values(array_filter($flags, static fn (string $f): bool => !str_starts_with($f, '\\')));
    }

    /**
     * Whether the sender's domain is proved (DMARC), from the results our own
     * mail server wrote. Other servers' claims are not believed.
     *
     * @return 'pass'|'fail'|null
     */
    private function authentication(IMessage $message): ?string
    {
        $results = (string) $message->getHeader('Authentication-Results')?->getRawValue();
        if ('' === $this->hostname || 1 !== preg_match('/^\s*'.preg_quote($this->hostname, '/').'\s*;/i', $results)) {
            return null;
        }

        return match (true) {
            1 === preg_match('/\bdmarc=pass\b/i', $results) => 'pass',
            1 === preg_match('/\bdmarc=fail\b/i', $results) => 'fail',
            default => null,
        };
    }

    /** Where to unsubscribe: a web page first, else an address. */
    private static function unsubscribe(string $header): ?string
    {
        preg_match_all('/<\s*((?:https:\/\/|mailto:)[^<>\s]{1,1000})\s*>/i', $header, $m);
        usort($m[1], static fn (string $a, string $b): int => str_starts_with(strtolower($b), 'https') <=> str_starts_with(strtolower($a), 'https'));

        return $m[1][0] ?? null;
    }

    private static function messageId(string $value): ?string
    {
        return self::messageIds($value)[0] ?? null;
    }

    /**
     * @return list<string>
     */
    private static function messageIds(string $value): array
    {
        preg_match_all('/<([^<>\s]{1,250})>/', $value, $m);

        return $m[1];
    }

    /**
     * Display name: the last level of the path, decoded from modified UTF-7.
     */
    public static function folderName(string $path, string $delimiter): string
    {
        $last = '' === $delimiter ? $path : substr((string) strrchr($delimiter.$path, $delimiter), 1);

        return mb_convert_encoding($last, 'UTF-8', 'UTF7-IMAP');
    }

    /**
     * @param list<string> $flags
     */
    private static function specialUse(array $flags): ?string
    {
        foreach (self::SPECIAL_ORDER as $use) {
            if (self::hasFlag($flags, $use)) {
                return $use;
            }
        }

        return null;
    }

    private static function rank(FolderView $folder): int
    {
        if ($folder->isInbox()) {
            return 0;
        }
        $index = array_search($folder->specialUse, self::SPECIAL_ORDER, true);

        return false === $index ? 100 : 1 + $index;
    }
}
