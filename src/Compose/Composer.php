<?php

declare(strict_types=1);

namespace App\Compose;

use App\Contacts\Suggestions;
use App\Entity\UserSettings;
use App\Imap\Exception\CommandFailed;
use App\Imap\SearchCriteria;
use App\Mail\Address;
use App\Mail\MailboxReader;
use App\Mail\MailboxSession;
use App\Mail\MessageView;
use App\Mail\Outcome;
use App\Repository\ContactRepository;
use App\Server\Aliases;
use App\Space\SafeHost;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Address as MimeAddress;
use Symfony\Component\Mime\Email;
use Symfony\Contracts\Translation\TranslatorInterface;

use function Symfony\Component\Translation\t;

/**
 * Prepares, saves and sends the messages users write.
 *
 * Sending goes through the instance's SMTP submission server with the
 * user's own credentials, so the mail server applies its rules (sender must
 * match the login, limits, signing). A copy is kept in Sent.
 */
final readonly class Composer
{
    /** Total size of the attachments of one message. */
    public const MAX_ATTACHMENTS_BYTES = 25 * 1024 * 1024;

    public function __construct(
        private MailboxSession $mailbox,
        private MailboxReader $reader,
        private BodySanitizer $sanitizer,
        private ContactRepository $contacts,
        private Suggestions $suggestions,
        private SafeHost $hosts,
        private Aliases $aliases,
        private TranslatorInterface $translator,
        #[Autowire(param: 'mailbox.smtp_host')] private string $smtpHost,
        #[Autowire(param: 'mailbox.smtp_port')] private int $smtpPort,
        #[Autowire(param: 'mailbox.tls_verify')] private bool $verifyTls,
        #[Autowire(env: 'MAILBOX_TIMEZONE')] private string $timezone,
    ) {
    }

    /**
     * A draft answering or forwarding a message.
     *
     * @param 'reply'|'all'|'forward' $mode
     */
    public function prefill(string $mode, string $path, int $uid, UserSettings $settings): Draft
    {
        $original = $this->reader->message($path, $uid, false, false);
        $me = mb_strtolower($this->mailbox->address());
        $own = [$me, ...$this->senders()];
        $draft = new Draft();
        // Written to one of the other addresses: answered from it.
        foreach ([...$original->to, ...$original->cc] as $address) {
            if (\in_array(mb_strtolower($address->address), $this->senders(), true)) {
                $draft->from = mb_strtolower($address->address);
                break;
            }
        }
        $draft->mode = $mode;
        $draft->replyPath = $path;
        $draft->replyUid = $uid;

        if ('forward' === $mode) {
            $draft->subject = self::prefixed('Fwd: ', $original->subject);
            $draft->html = $this->signature($settings, true, $draft->from);
            $draft->quote = $this->forwardedBlock($original);
            $draft->sourcePath = $path;
            $draft->sourceUid = $uid;
            foreach ($original->attachments as $file) {
                // A file the virus scanner blocked is not passed on: the server would refuse the message.
                if (null !== $file->virus) {
                    continue;
                }
                $draft->sourceAttachments[] = ['index' => $file->index, 'filename' => $file->filename, 'size' => $file->size, 'mimeType' => $file->mimeType];
                $draft->keep[] = $file->index;
            }

            return $draft;
        }

        $draft->subject = self::prefixed('Re: ', $original->subject);
        $replyTo = [] !== $original->replyTo ? $original->replyTo : $original->from;
        // Answering one's own sent message goes to its recipients.
        if (1 === \count($replyTo) && \in_array(mb_strtolower($replyTo[0]->address), $own, true)) {
            $replyTo = $original->to;
        }
        $to = $replyTo;
        $cc = [];
        if ('all' === $mode) {
            $seen = array_map(static fn (Address $a): string => mb_strtolower($a->address), $to);
            foreach ([...$original->to, ...$original->cc] as $address) {
                $key = mb_strtolower($address->address);
                if (!\in_array($key, $own, true) && !\in_array($key, $seen, true)) {
                    $cc[] = $address;
                    $seen[] = $key;
                }
            }
        }
        $draft->to = AddressList::format($to);
        $draft->cc = AddressList::format($cc);
        $draft->inReplyTo = $original->messageId;
        $draft->references = array_values(array_filter([...$original->references, $original->messageId]));
        $draft->html = $this->signature($settings, true, $draft->from);
        $draft->quote = $this->quotedBlock($original);

        return $draft;
    }

    /**
     * A new message, possibly addressed already (mailto: links, contacts).
     */
    public function blank(UserSettings $settings, string $to = '', string $subject = ''): Draft
    {
        $draft = new Draft();
        [$valid] = AddressList::parse($to);
        $draft->to = AddressList::format($valid);
        $draft->subject = mb_substr(trim($subject), 0, 300);
        $draft->html = $this->signature($settings, false);

        return $draft;
    }

    /**
     * Reopens a saved draft.
     */
    public function load(int $draftUid): Draft
    {
        $drafts = $this->draftsPath();
        $message = $this->reader->message($drafts, $draftUid, true, false);
        $draft = new Draft();
        $draft->draftUid = $draftUid;
        $draft->from = mb_strtolower($message->sender()->address ?? '');
        $draft->to = AddressList::format($message->to);
        $draft->cc = AddressList::format($message->cc);
        $draft->bcc = 1 === preg_match('/^Bcc:[ \t]*(.*(?:\r?\n[ \t].*)*)/im', (string) strstr($this->reader->source($drafts, $draftUid)."\r\n\r\n", "\r\n\r\n", true), $m) ? mb_decode_mimeheader(trim((string) preg_replace('/\s+/', ' ', $m[1]))) : '';
        $draft->subject = $message->subject;
        [$draft->html, $draft->quote] = self::splitQuote($message->html ?? nl2br(htmlspecialchars($message->text)));
        $draft->inReplyTo = array_last($message->references);
        $draft->references = $message->references;
        $draft->sourcePath = $drafts;
        $draft->sourceUid = $draftUid;
        foreach ($message->attachments as $file) {
            $draft->sourceAttachments[] = ['index' => $file->index, 'filename' => $file->filename, 'size' => $file->size, 'mimeType' => $file->mimeType];
            $draft->keep[] = $file->index;
        }

        return $draft;
    }

    /**
     * Sends the message, keeps it in Sent, flags the original and forgets
     * the draft.
     *
     * @throws ComposeException with a message for the user
     */
    /** @return string its Message-ID */
    public function send(Draft $draft, UserSettings $settings): string
    {
        if ([] !== $draft->rejected) {
            throw new ComposeException('These files could not be attached: {list}', ['list' => implode(', ', $draft->rejected)]);
        }
        $email = $this->build($draft, $settings, forSending: true);
        if ([] === $email->getTo() && [] === $email->getCc() && [] === $email->getBcc()) {
            throw new ComposeException('Add at least one recipient.');
        }

        try {
            $sent = $this->transport()->send($email);
        } catch (TransportExceptionInterface $e) {
            [$text, $parameters] = self::explain($e);
            throw new ComposeException($text, $parameters, $e);
        }

        $client = $this->mailbox->client();
        $raw = $sent?->toString() ?? $email->toString();
        // Some providers keep a copy by themselves.
        if ('smtp.gmail.com' !== $this->mailbox->space()?->smtpHost) {
            $client->append($this->specialPath('\\Sent', 'Sent'), $raw, ['\\Seen']);
        }

        $this->finish($draft);

        return trim((string) $email->getHeaders()->get('Message-ID')?->getBodyAsString(), '<>');
    }

    /**
     * Sends a message made elsewhere (an answer to an invitation) from the
     * mailbox's own address, and keeps it in Sent.
     *
     * @throws ComposeException
     */
    public function sendPrepared(Email $email, UserSettings $settings): void
    {
        $email->from(new MimeAddress($this->mailbox->address(), $settings->displayName));
        try {
            $sent = $this->transport()->send($email);
        } catch (TransportExceptionInterface $e) {
            [$text, $parameters] = self::explain($e);
            throw new ComposeException($text, $parameters, $e);
        }
        if ('smtp.gmail.com' !== $this->mailbox->space()?->smtpHost) {
            $this->mailbox->client()->append($this->specialPath('\\Sent', 'Sent'), $sent?->toString() ?? $email->toString(), ['\\Seen']);
        }
    }

    /**
     * Ready to be sent without its author.
     *
     * @return array{subject: string, recipients: list<string>, raw: string, draft: string}
     */
    public function prepare(Draft $draft, UserSettings $settings, \DateTimeImmutable $at): array
    {
        if ([] !== $draft->rejected) {
            throw new ComposeException('These files could not be attached: {list}', ['list' => implode(', ', $draft->rejected)]);
        }
        $email = $this->build($draft, $settings, forSending: true)->date($at->setTimezone(new \DateTimeZone($this->timezone)));
        $recipients = array_values(array_unique(array_map(static fn (MimeAddress $a): string => $a->getAddress(), [...$email->getTo(), ...$email->getCc(), ...$email->getBcc()])));
        if ([] === $recipients) {
            throw new ComposeException('Add at least one recipient.');
        }

        return ['subject' => $draft->subject, 'recipients' => $recipients, 'raw' => base64_encode($email->toString()), 'draft' => base64_encode(self::draftSource($this->build($draft, $settings, forSending: false)))];
    }

    /** Bcc never travels: in a draft it has to stay. */
    private static function draftSource(Email $email): string
    {
        $bcc = array_map(static fn (MimeAddress $a): string => $a->toString(), $email->getBcc());

        return ([] === $bcc ? '' : 'Bcc: '.implode(",\r\n ", $bcc)."\r\n").$email->toString();
    }

    public function restoreDraft(string $raw): void
    {
        $this->mailbox->client()->append($this->draftsPath(), $raw, ['\\Seen', '\\Draft']);
    }

    /** Once it left: the original is marked, the draft is gone. */
    public function finish(Draft $draft): void
    {
        $client = $this->mailbox->client();
        if (null !== $draft->replyPath && null !== $draft->replyUid) {
            try {
                $client->select($draft->replyPath);
                $client->store([$draft->replyUid], ['forward' === $draft->mode ? '$Forwarded' : '\\Answered'], true);
            } catch (\Throwable) {
                // The original may have been moved meanwhile.
            }
        }
        $this->deleteDraft($draft->draftUid);
        $this->suggestions->forget($this->mailbox->owner());
        $this->contacts->remember($this->mailbox->owner(), [
            ...AddressList::parse($draft->to)[0], ...AddressList::parse($draft->cc)[0], ...AddressList::parse($draft->bcc)[0],
        ]);
    }

    private function transport(): TransportInterface
    {
        $space = $this->mailbox->space();
        $host = $space->smtpHost ?? $this->smtpHost;
        $port = $space->smtpPort ?? $this->smtpPort;
        if (null !== $space && '' === $host) {
            throw new ComposeException('This mailbox has no sending server. Add one in Settings › Mailboxes.');
        }
        try {
            $address = null === $space ? $host : $this->hosts->resolve($host);
        } catch (\InvalidArgumentException $e) {
            throw new ComposeException($e->getMessage(), [], $e);
        }
        $transport = new EsmtpTransport($address, $port, 465 === $port);
        $transport->setRequireTls(465 !== $port);
        $transport->setUsername($space->username ?? $this->mailbox->address());
        $transport->setPassword($this->mailbox->password());
        $stream = $transport->getStream();
        if ($stream instanceof SocketStream) {
            $verify = $this->verifyTls || (null !== $space && !$this->hosts->allowsPrivate());
            $stream->setTimeout(30);
            // The address was checked; the certificate names the host.
            $stream->setStreamOptions(['ssl' => ['peer_name' => $host, 'verify_peer' => $verify, 'verify_peer_name' => $verify]]);
        }

        return $transport;
    }

    /**
     * Saves the draft in Drafts (replacing the previous version).
     *
     * @return int UID of the saved draft
     */
    public function save(Draft $draft, UserSettings $settings): int
    {
        $email = $this->build($draft, $settings, forSending: false);
        $client = $this->mailbox->client();
        $drafts = $this->draftsPath();
        $uid = $client->append($drafts, self::draftSource($email), ['\\Seen', '\\Draft']);
        $this->deleteDraft($draft->draftUid);
        if (null === $uid) {
            // Server without UIDPLUS: find it by its Message-ID.
            $client->select($drafts);
            $id = $email->getHeaders()->getHeaderBody('Message-ID');
            $uid = $client->searchUids(SearchCriteria::all()->header('Message-ID', '<'.$id.'>'))[0] ?? 0;
        }

        return $uid;
    }

    /** Put aside, not lost: undone from the notice, or found in Trash. */
    public function discard(?int $uid): ?Outcome
    {
        if (null === $uid) {
            return null;
        }
        $client = $this->mailbox->client();
        $drafts = $this->draftsPath();
        $trash = $this->specialPath('\\Trash', 'Trash');
        $client->select($drafts);
        $moved = $client->move([$uid], $trash);

        return new Outcome(t('Draft moved to Trash'), $trash, $moved, $drafts);
    }

    /** @return int|null the draft that answers this message */
    public function pendingReply(string $messageId): ?int
    {
        if ('' === $messageId) {
            return null;
        }
        $client = $this->mailbox->client();
        try {
            $client->select($this->draftsPath());
        } catch (CommandFailed) {
            return null;
        }

        return $client->searchUids(SearchCriteria::all()->header('In-Reply-To', '<'.trim($messageId, '<>').'>'))[0] ?? null;
    }

    public function deleteDraft(?int $uid): void
    {
        if (null === $uid) {
            return;
        }
        $client = $this->mailbox->client();
        $client->select($this->draftsPath());
        $client->expunge([$uid]);
    }

    private function build(Draft $draft, UserSettings $settings, bool $forSending): Email
    {
        $address = \in_array($draft->from, $this->senders(), true) ? $draft->from : $this->mailbox->address();
        $email = new Email()
            ->from(new MimeAddress($address, $settings->displayName))
            ->subject($draft->subject);

        foreach (['to' => $draft->to, 'cc' => $draft->cc, 'bcc' => $draft->bcc] as $field => $value) {
            [$valid, $invalid] = AddressList::parse($value);
            if ($forSending && [] !== $invalid) {
                throw new ComposeException('Check the address: {list}', ['list' => implode(', ', $invalid)]);
            }
            if (\count($valid) > AddressList::MAX) {
                throw new ComposeException('At most {n} recipients per field.', ['n' => AddressList::MAX]);
            }
            $mime = array_map(static fn (Address $a): MimeAddress => new MimeAddress($a->address, $a->name), $valid);
            if ([] !== $mime) {
                $email->{$field}(...$mime);
            }
        }

        $html = $this->sanitizer->html($draft->html).$this->sanitizer->html($draft->quote);
        $html = $this->embedImages($email, $html);
        $email->html('' === $html ? '<p></p>' : self::directed($html))->text($this->sanitizer->text($html));

        $headers = $email->getHeaders();
        $headers->addIdHeader('Message-ID', bin2hex(random_bytes(12)).'@'.substr((string) strrchr($address, '@'), 1));
        if (null !== $draft->inReplyTo) {
            $headers->addIdHeader('In-Reply-To', $draft->inReplyTo);
        }
        if ([] !== $draft->references) {
            $headers->addIdHeader('References', \array_slice(array_values(array_unique($draft->references)), -20));
        }
        $headers->addTextHeader('User-Agent', 'Mailbox');

        $total = 0;
        if (null !== $draft->sourcePath && null !== $draft->sourceUid && [] !== $draft->keep) {
            foreach ($draft->keep as $index) {
                try {
                    $file = $this->reader->attachment($draft->sourcePath, $draft->sourceUid, $index);
                } catch (\InvalidArgumentException) {
                    continue;
                }
                $total += \strlen($file['content']);
                $email->attach($file['content'], $file['filename'], $file['mimeType']);
            }
        }
        foreach ($draft->uploads as $upload) {
            $total += (int) $upload->getSize();
            $email->attachFromPath($upload->getPathname(), self::uploadName($upload->getClientOriginalName()), $upload->getMimeType() ?? 'application/octet-stream');
        }
        if ($total > self::MAX_ATTACHMENTS_BYTES) {
            throw new ComposeException('Attachments are limited to {n} MB per message.', ['n' => self::MAX_ATTACHMENTS_BYTES / 1024 / 1024]);
        }

        return $email;
    }

    /**
     * Pictures placed in the text travel as parts of the message (cid:),
     * which every mail program shows; data: URLs are often blocked.
     */
    /**
     * @return list<string> the other addresses one may write from
     */
    public function senders(): array
    {
        return null === $this->mailbox->space() ? $this->aliases->sendable($this->mailbox->address()) : [];
    }

    private function embedImages(Email $email, string $html): string
    {
        $count = 0;

        return (string) preg_replace_callback(
            '#src="data:(image/(?:png|jpeg|gif|webp));base64,([^"]+)"#',
            static function (array $m) use ($email, &$count): string {
                $bytes = base64_decode(html_entity_decode($m[2], \ENT_QUOTES | \ENT_HTML5), true);
                if (false === $bytes || \strlen($bytes) > self::MAX_ATTACHMENTS_BYTES) {
                    return 'src=""';
                }
                $name = 'image-'.++$count.'.'.substr($m[1], 6);
                $email->embed($bytes, $name, $m[1]);

                return 'src="cid:'.$name.'"';
            },
            $html,
        );
    }

    /**
     * @return array{string, string} what the user wrote, and the quoted message
     */
    private static function splitQuote(string $html): array
    {
        $at = strpos($html, '<div data-quote=');

        return false === $at ? [$html, ''] : [substr($html, 0, $at), substr($html, $at)];
    }

    private function signature(UserSettings $settings, bool $reply, ?string $from = null): string
    {
        if ($reply && !$settings->signatureOnReplies) {
            return '<p><br></p>';
        }
        $signature = $this->signatures($settings)[$from ?? ''] ?? '';

        return '<p><br></p>'.$signature;
    }

    /**
     * The signature block of each address one writes from, '' for the main
     * one, so the editor can change it with the sender.
     *
     * @return array<string, string> address => HTML ('' when unsigned)
     */
    public function signatures(UserSettings $settings): array
    {
        $html = static fn (string $text): string => '' === trim($text) ? '' : '<div class="signature">-- <br>'.nl2br(htmlspecialchars(trim($text))).'</div>';
        $all = ['' => $html($settings->signature)];
        foreach ($this->senders() as $address) {
            $all[$address] = $all[''];
        }
        if (null === $this->mailbox->space()) {
            foreach ($this->aliases->signatures($this->mailbox->address()) as $address => $text) {
                $all[$address] = $html($text);
            }
        }

        return $all;
    }

    private function quotedBlock(MessageView $original): string
    {
        $sender = $original->sender();
        $intro = htmlspecialchars($this->translator->trans('On {date}, {name} wrote:', [
            'date' => $this->date($original),
            'name' => (string) ($sender ?? '?'),
        ]));

        return '<div data-quote="1"><p>'.$intro.'</p><blockquote>'.$this->originalBody($original).'</blockquote></div>';
    }

    private function forwardedBlock(MessageView $original): string
    {
        $t = $this->translator;
        $lines = [
            '---------- '.$t->trans('Forwarded message').' ----------',
            $t->trans('From').': '.implode(', ', array_map(strval(...), $original->from)),
            $t->trans('Date').': '.$this->date($original),
            $t->trans('Subject').': '.$original->subject,
            $t->trans('To').': '.implode(', ', array_map(strval(...), $original->to)),
        ];
        if ([] !== $original->cc) {
            $lines[] = 'Cc: '.implode(', ', array_map(strval(...), $original->cc));
        }

        return '<div data-quote="1"><p>'.implode('<br>', array_map(htmlspecialchars(...), $lines)).'</p>'.$this->originalBody($original).'</div>';
    }

    private function date(MessageView $message): string
    {
        if (null === $message->date) {
            return '?';
        }

        return (string) new \IntlDateFormatter($this->translator->getLocale(), \IntlDateFormatter::MEDIUM, \IntlDateFormatter::SHORT, $this->timezone)->format($message->date);
    }

    private function originalBody(MessageView $original): string
    {
        // html is already sanitized for display; text is escaped here.
        return $original->html ?? '<p>'.nl2br(htmlspecialchars($original->text)).'</p>';
    }

    private function draftsPath(): string
    {
        return $this->specialPath('\\Drafts', 'Drafts');
    }

    private function specialPath(string $use, string $name): string
    {
        $folder = $this->reader->special($use) ?? $this->reader->folder($name);
        if (null !== $folder) {
            return $folder->path;
        }
        $this->mailbox->client()->createMailbox($name);

        return $name;
    }

    /** "Re: " once, not "Re: Re: Re: "; same for "Fwd: ". */
    public static function prefixed(string $prefix, string $subject): string
    {
        $subject = trim($subject);
        // What mail programs write in the languages of the interface, so no "Re: SV: Re:".
        $pattern = 'Re: ' === $prefix
            ? '/^(re|aw|sv|vs|odp|r|res|ynt|antw|отв|ответ|відп|απ|σχετ|vá|válasz|tl|trả lời|balas|رد|תשובה|השב|پاسخ|回复|答复|회신|返信)(\[\d+\])?\s*[:：]/iu'
            : '/^(fwd?|tr|wg|rv|enc|doorst|vb|vl|pd|i|ilt|пересл|πρθ|továbbítás|chuyển tiếp|teruskan|توجيه|إعادة توجيه|הועבר|העבר|هدایت|転送|转发|전달)(\[\d+\])?\s*[:：]/iu';

        return 1 === preg_match($pattern, $subject) ? $subject : $prefix.$subject;
    }

    private static function uploadName(string $name): string
    {
        $name = preg_replace('/[\x00-\x1f\x7f\/\\\\]+/u', '_', basename(str_replace('\\', '/', $name))) ?? '';

        return '' === $name ? 'attachment' : mb_substr($name, 0, 200);
    }

    /**
     * @return array{0: string, 1: array<string, string>} message and its parameters
     */
    public static function explain(TransportExceptionInterface $e): array
    {
        $text = $e->getMessage();
        $reply = ['reply' => self::serverReply($text)];

        return match (true) {
            str_contains($text, '535') || false !== stripos($text, 'authentication') => ['The mail server refused your credentials. Sign out and in again.', []],
            str_contains($text, '553') || str_contains($text, 'not owned by user') => ['The mail server does not let you send from this address.', []],
            false !== stripos($text, 'malware') || false !== stripos($text, 'virus') => ['The message was refused: an attachment contains malware. Remove it and send again.', []],
            1 === preg_match('/5\.1\.1\s*<([^>]+)>|<([^>]+)>:\s*Recipient address rejected/i', $text, $m) => ['{address} does not exist: check the address.', ['address' => '' !== $m[1] ? $m[1] : ($m[2] ?? '')]],
            str_contains($text, '550') || str_contains($text, '554') => ['The mail server refused a recipient: {reply}', $reply],
            str_contains($text, '552') => ['The message is too large for the mail server.', []],
            false !== stripos($text, 'Connection') => ['Cannot reach the mail server to send. Try again in a moment.', []],
            default => ['The message could not be sent: {reply}', $reply],
        };
    }

    /** What the server said, without what the mail library wraps around it. */
    private static function serverReply(string $text): string
    {
        if (1 === preg_match('/with message "(.+)"/s', $text, $m)) {
            $text = $m[1];
        }

        return mb_substr(trim(preg_replace('/\s+/', ' ', $text) ?? $text), 0, 200);
    }

    /**
     * Each paragraph reads in the direction of its own words in any mail
     * program: Arabic or Hebrew from the right, the rest from the left.
     */
    public static function directed(string $html): string
    {
        return (string) preg_replace('/<(p|li|blockquote|h[1-6])(?=[\s>])(?![^>]*\sdir=)/i', '<$1 dir="auto"', $html);
    }
}
