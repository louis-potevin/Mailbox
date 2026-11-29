<?php

declare(strict_types=1);

namespace App\Mail;

use Webklex\PHPIMAP\Message;

/**
 * Reads folders and message lists of the signed-in mailbox.
 */
final class MailboxReader
{
    public const PER_PAGE = 50;

    /** Sidebar order of the special folders (RFC 6154), after the inbox. */
    private const SPECIAL_ORDER = ['\\Drafts', '\\Sent', '\\Archive', '\\Junk', '\\Trash'];

    public function __construct(
        private readonly MailboxSession $mailbox,
        private readonly MailHtmlSanitizer $sanitizer,
    ) {
    }

    /**
     * @return list<FolderView> inbox first, then special folders, then the
     *                          others by name
     */
    public function folders(): array
    {
        $client = $this->mailbox->client();
        $folders = [];
        foreach ($client->getConnection()->folders('', '*')->validatedData() as $path => $info) {
            $flags = $info['flags'] ?? [];
            if (\in_array('\\Noselect', $flags, true) || \in_array('\\NonExistent', $flags, true)) {
                continue;
            }
            $status = $client->getFolderByPath((string) $path)->status();
            $folders[] = new FolderView(
                path: (string) $path,
                name: self::folderName((string) $path, $info['delimiter'] ?? '/'),
                specialUse: self::specialUse($flags),
                total: (int) ($status['messages'] ?? 0),
                unseen: (int) ($status['unseen'] ?? 0),
            );
        }

        usort($folders, static fn (FolderView $a, FolderView $b): int => [self::rank($a), $a->name] <=> [self::rank($b), $b->name]);

        return $folders;
    }

    /**
     * @param string|null $search words searched in headers and body (IMAP
     *                            SEARCH TEXT), or null for the whole folder
     */
    public function page(string $folderPath, int $page, ?string $search = null): MessagePage
    {
        $folder = $this->mailbox->client()->getFolderByPath($folderPath);
        if (null === $folder) {
            throw new \InvalidArgumentException(sprintf('Unknown folder "%s".', $folderPath));
        }
        $search = null === $search ? '' : trim($search);
        $query = static fn () => '' === $search ? $folder->messages()->all() : $folder->messages()->text($search);
        $total = '' === $search ? (int) ($folder->status()['messages'] ?? 0) : $query()->count();
        $page = max(1, min($page, max(1, (int) ceil($total / self::PER_PAGE))));

        $messages = 0 === $total ? [] : $query()
            ->leaveUnread()
            ->setFetchBody(false)
            ->setFetchOrder('desc')
            ->limit(self::PER_PAGE, $page)
            ->get()
            ->map(self::summarize(...))
            ->all();

        // The page holds the right messages, but not necessarily in order.
        usort($messages, static fn (MessageSummary $a, MessageSummary $b): int => $b->uid <=> $a->uid);

        return new MessagePage(array_values($messages), $page, self::PER_PAGE, $total);
    }

    /**
     * Opens a message and marks it as read.
     *
     * @throws \InvalidArgumentException when the folder or message does not exist
     */
    public function message(string $folderPath, int $uid, bool $allowRemoteImages): MessageView
    {
        $folder = $this->mailbox->client()->getFolderByPath($folderPath);
        if (null === $folder) {
            throw new \InvalidArgumentException(sprintf('Unknown folder "%s".', $folderPath));
        }
        try {
            $message = $folder->query()->leaveUnread()->getMessageByUid($uid);
        } catch (\Webklex\PHPIMAP\Exceptions\MessageNotFoundException|\Webklex\PHPIMAP\Exceptions\MessageHeaderFetchingException|\Webklex\PHPIMAP\Exceptions\ResponseException) {
            // An unknown UID comes back as "no headers found".
            throw new \InvalidArgumentException(sprintf('No message %d in "%s".', $uid, $folderPath));
        }
        $message->setFlag('Seen');

        $html = $message->hasHTMLBody() ? $message->getHTMLBody() : null;
        $flags = array_map('strtolower', array_keys($message->getFlags()->toArray()));
        $date = $message->getDate()->first();

        return new MessageView(
            uid: $uid,
            folderPath: $folderPath,
            subject: self::decodeHeader((string) $message->getSubject()),
            from: self::addresses($message->getFrom()),
            to: self::addresses($message->getTo()),
            cc: self::addresses($message->getCc()),
            date: $date instanceof \DateTimeInterface ? \DateTimeImmutable::createFromInterface($date) : null,
            html: null === $html ? null : $this->sanitizer->sanitize($html, $allowRemoteImages),
            text: $message->hasTextBody() ? $message->getTextBody() : '',
            hasBlockedImages: null !== $html && !$allowRemoteImages && $this->sanitizer->hasRemoteImages($html),
            flagged: \in_array('flagged', $flags, true),
        );
    }

    /**
     * @return list<Address>
     */
    private static function addresses(\Webklex\PHPIMAP\Attribute $attribute): array
    {
        $addresses = [];
        foreach ($attribute->toArray() as $address) {
            if (!empty($address->mail)) {
                $addresses[] = new Address((string) $address->mail, self::decodeHeader((string) ($address->personal ?? '')));
            }
        }

        return $addresses;
    }

    private static function summarize(Message $message): MessageSummary
    {
        $from = $message->getFrom()->first();
        $flags = array_map('strtolower', array_keys($message->getFlags()->toArray()));
        $date = $message->getDate()->first();

        return new MessageSummary(
            uid: (int) $message->getUid(),
            subject: self::decodeHeader((string) $message->getSubject()),
            fromName: self::decodeHeader((string) ($from->personal ?? '')),
            fromAddress: (string) ($from->mail ?? ''),
            date: $date instanceof \DateTimeInterface ? \DateTimeImmutable::createFromInterface($date) : null,
            seen: \in_array('seen', $flags, true),
            flagged: \in_array('flagged', $flags, true),
            answered: \in_array('answered', $flags, true),
        );
    }

    /**
     * Decodes MIME encoded words ("=?utf-8?b?...?="), which the IMAP library
     * leaves as they are when the body is not fetched.
     */
    public static function decodeHeader(string $value): string
    {
        if (!str_contains($value, '=?')) {
            return $value;
        }

        return mb_decode_mimeheader($value);
    }

    /**
     * Display name: the last level of the path, decoded from modified UTF-7.
     */
    public static function folderName(string $path, string $delimiter): string
    {
        $last = '' === $delimiter ? $path : (string) substr((string) strrchr($delimiter.$path, $delimiter), 1);

        return mb_convert_encoding($last, 'UTF-8', 'UTF7-IMAP');
    }

    /**
     * @param list<string> $flags
     */
    private static function specialUse(array $flags): ?string
    {
        foreach (self::SPECIAL_ORDER as $use) {
            if (\in_array($use, $flags, true)) {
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
