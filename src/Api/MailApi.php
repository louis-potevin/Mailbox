<?php

declare(strict_types=1);

namespace App\Api;

use App\Billing\SendLimit;
use App\Compose\ComposeException;
use App\Compose\Composer;
use App\Compose\Draft;
use App\Entity\Contact;
use App\Entity\Label;
use App\Imap\SearchCriteria;
use App\Mail\Address;
use App\Mail\Attachment;
use App\Mail\FolderView;
use App\Mail\MailboxCleaner;
use App\Mail\MailboxReader;
use App\Mail\MailboxSession;
use App\Mail\MailboxWriter;
use App\Mail\MessageSummary;
use App\Mail\MessageView;
use App\Mail\Outcome;
use App\Mail\SearchQuery;
use App\Mail\SenderStat;
use App\Repository\ContactRepository;
use App\Repository\LabelRepository;
use App\Repository\UserSettingsRepository;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * What programs can do with a mailbox, in plain values. The REST API and the
 * MCP server are two doors to this.
 */
final class MailApi
{
    public const array MESSAGE_FIELDS = ['from', 'to', 'cc', 'bcc', 'subject', 'text', 'html', 'attachments', 'reply_to_message', 'reply_all'];
    public const array CONTACT_FIELDS = ['address', 'name', 'organization', 'phone', 'notes', 'favorite'];
    public const int MAX_LIMIT = 100;
    public const array ROLES = ['inbox' => 'INBOX', 'drafts' => '\\Drafts', 'sent' => '\\Sent', 'archive' => '\\Archive', 'junk' => '\\Junk', 'trash' => '\\Trash'];
    /** action => what the writer calls it */
    public const array ACTIONS = ['read' => 'read', 'unread' => 'unread', 'star' => 'flag', 'unstar' => 'unflag', 'archive' => 'archive', 'junk' => 'junk', 'not_junk' => 'not-junk', 'trash' => 'trash', 'restore' => 'restore', 'delete' => 'delete', 'move' => 'move', 'add_label' => 'label', 'remove_label' => 'unlabel'];

    public function __construct(
        private readonly MailboxSession $mailbox,
        private readonly MailboxReader $reader,
        private readonly MailboxWriter $writer,
        private readonly MailboxCleaner $cleaner,
        private readonly Composer $composer,
        private readonly LabelRepository $labels,
        private readonly ContactRepository $contacts,
        private readonly UserSettingsRepository $settings,
        private readonly ValidatorInterface $validator,
        private readonly SendLimit $sendLimit,
    ) {
    }

    // ---- Account and folders ---------------------------------------------------------

    /**
     * @return array<string, mixed>
     */
    public function account(ApiUser $user): array
    {
        $quota = $this->reader->quota();

        return [
            'address' => $this->mailbox->address(),
            'name' => $this->settings->forAddress($this->mailbox->address())->displayName,
            'storage' => null === $quota ? null : ['used' => $quota['used'], 'limit' => $quota['limit']],
            'token' => ['name' => $user->token->name, 'scopes' => $user->token->scopes, 'expires_at' => $user->token->expiresAt?->format(\DATE_ATOM)],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function folders(): array
    {
        return array_map(self::folder(...), $this->reader->folders());
    }

    /**
     * @return array<string, mixed>
     */
    public function createFolder(string $name, ?string $parent): array
    {
        if (array_any($this->reader->folders(), static fn (FolderView $f): bool => mb_strtolower($f->fullName()) === mb_strtolower($name) && null === $parent)) {
            throw new ApiProblem(409, 'conflict', 'A folder with this name already exists.');
        }
        $path = $this->guard(fn (): string => $this->writer->createFolder($name, null === $parent ? null : $this->resolveFolder($parent)->path));

        return ['id' => self::encode($path), 'name' => $name];
    }

    /**
     * @return array<string, mixed>
     */
    public function renameFolder(string $id, string $name): array
    {
        $folder = $this->resolveFolder($id);
        $path = $this->guard(fn (): string => $this->writer->renameFolder($folder->path, $name));

        return ['id' => self::encode($path), 'name' => $name];
    }

    public function deleteFolder(string $id): void
    {
        $folder = $this->resolveFolder($id);
        $this->guard(fn () => $this->writer->deleteFolder($folder->path));
    }

    public function emptyFolder(string $id): int
    {
        $folder = $this->resolveFolder($id);
        if (!$folder->is('\\Trash')) {
            throw ApiProblem::invalid('Only Trash can be emptied.');
        }

        return $this->writer->emptyFolder($folder->path);
    }

    /**
     * @return array<string, mixed>
     */
    public function senders(string $id, int $limit): array
    {
        $report = $this->cleaner->senders($this->resolveFolder($id)->path, max(1, min($limit, 500)));

        return [
            'messages' => $report['messages'],
            'size' => $report['bytes'],
            'partial' => $report['partial'],
            'senders' => array_map(static fn (SenderStat $s): array => ['address' => $s->address, 'name' => $s->name, 'messages' => $s->messages, 'unread' => $s->unread, 'size' => $s->bytes, 'latest' => $s->latest?->format(\DATE_ATOM), 'unsubscribe' => $s->unsubscribe], $report['senders']),
        ];
    }

    // ---- Messages --------------------------------------------------------------------

    /**
     * @return array{data: list<array<string, mixed>>, total: int, next: string|null}
     */
    public function search(string $folderId, string $query, int $limit, ?string $cursor): array
    {
        if ($limit < 1 || $limit > self::MAX_LIMIT) {
            throw ApiProblem::invalid('limit: from 1 to '.self::MAX_LIMIT.'.');
        }
        $folder = $this->resolveFolder($folderId);
        $client = $this->mailbox->client();
        $validity = $client->select($folder->path)->uidValidity;
        $uids = $client->searchUids($this->criteria($query));
        $start = 0;
        if (null !== $cursor && '' !== $cursor) {
            if (1 !== preg_match('/^\d+\.\d+$/', self::decode($cursor))) {
                throw ApiProblem::invalid('Unknown cursor: use the one of the former page as it is.');
            }
            [$after, $offset] = array_map(intval(...), explode('.', self::decode($cursor), 2));
            // New or deleted messages shift the list: continue after the last
            // message given, or from the same place if it is gone.
            $at = array_search($after, $uids, true);
            $start = false === $at ? min($offset, \count($uids)) : $at + 1;
        }
        $page = \array_slice($uids, $start, $limit);
        $labels = $this->labels->byKeyword($this->mailbox->owner());
        $data = array_map(fn (MessageSummary $m): array => $this->summary($m, $validity, $labels), $this->reader->summaries($client, $page, $folder->path));
        $end = $start + \count($page);

        return ['data' => $data, 'total' => \count($uids), 'next' => $end < \count($uids) && [] !== $page ? self::encode(array_last($page).'.'.$end) : null];
    }

    /**
     * @return array<string, mixed>
     */
    public function message(string $id, bool $html): array
    {
        [$path, $uid] = $this->resolveMessage($id);
        $message = $this->guard(fn (): MessageView => $this->reader->message($path, $uid, false, false), true);
        $labels = $this->labels->byKeyword($this->mailbox->owner());

        return [
            'id' => $id,
            'folder_id' => self::encode($path),
            'subject' => $message->subject,
            'from' => null === $message->sender() ? null : self::address($message->sender()),
            'to' => array_map(self::address(...), $message->to),
            'cc' => array_map(self::address(...), $message->cc),
            'reply_to' => array_map(self::address(...), $message->replyTo),
            'date' => $message->date?->format(\DATE_ATOM),
            'read' => $message->seen,
            'starred' => $message->flagged,
            'draft' => $message->draft,
            'labels' => self::labelNames($message->keywords, $labels),
            'sender_verified' => match ($message->authentication) {
                'pass' => true, 'fail' => false, default => null,
            },
            'unsubscribe' => $message->unsubscribe,
            'message_id' => $message->messageId,
            'references' => $message->references,
            'text' => '' !== $message->text || null === $message->html ? $message->text : trim(html_entity_decode(strip_tags($message->html))),
            'html' => $html ? $message->html : null,
            'attachments' => array_map(static fn (Attachment $a): array => ['index' => $a->index, 'filename' => $a->filename, 'content_type' => $a->mimeType, 'size' => $a->size], $message->attachments),
        ];
    }

    public function raw(string $id): string
    {
        [$path, $uid] = $this->resolveMessage($id);

        return $this->guard(fn (): string => $this->reader->source($path, $uid), true);
    }

    /**
     * @return array{filename: string, mimeType: string, content: string}
     */
    public function attachment(string $id, int $index): array
    {
        [$path, $uid] = $this->resolveMessage($id);

        try {
            return $this->reader->attachment($path, $uid, $index);
        } catch (\InvalidArgumentException) {
            throw ApiProblem::notFound('This attachment');
        }
    }

    /**
     * @param list<string> $ids
     *
     * @return array<string, string> former identifier => new one, of those moved
     */
    public function act(array $ids, string $action, ?string $target, ApiUser $user): array
    {
        if ([] === $ids || \count($ids) > 1000) {
            throw ApiProblem::invalid('Give 1 to 1000 message identifiers.');
        }
        [$action, $target] = $this->action($action, $target, $user);
        $groups = [];
        foreach ($ids as $id) {
            [$path, $uid] = $this->resolveMessage($id);
            $groups[$path][] = $uid;
        }
        $moved = [];
        foreach ($groups as $path => $uids) {
            $done = $this->guard(fn (): Outcome => $this->writer->apply((string) $path, $uids, $action, $target));
            // Where they are now, when the server tells.
            if (null !== $done->folder && \count($done->uids) === \count($uids)) {
                sort($uids);
                foreach ($uids as $i => $uid) {
                    $moved[$this->messageId((string) $path, $uid)] = $this->messageId($done->folder, $done->uids[$i]);
                }
            }
        }

        return $moved;
    }

    /**
     * Acts on everything that matches, however many messages.
     *
     * @return array{matched: int, applied: bool}
     */
    public function actOnAll(string $folderId, string $query, string $action, ?string $target, bool $dryRun, ApiUser $user): array
    {
        $folder = $this->resolveFolder($folderId);
        [$action, $target] = $this->action($action, $target, $user);
        if (!$folder->allows($action)) {
            throw ApiProblem::invalid('This is not possible in this folder.');
        }
        $criteria = $this->criteria($query);
        $count = $this->cleaner->count($folder->path, $criteria);
        if ($dryRun || 0 === $count) {
            return ['matched' => $count, 'applied' => false];
        }
        $this->guard(fn () => $this->writer->applyToAll($folder->path, $criteria, $action, $target));

        return ['matched' => $count, 'applied' => true];
    }

    // ---- Writing ---------------------------------------------------------------------

    /**
     * @param array<string, mixed> $input to, cc, bcc, subject, text, html, attachments, reply_to_message, reply_all
     *
     * @return array<string, mixed>
     */
    public function write(array $input, bool $send, ApiUser $user): array
    {
        // The answer quotes the message: whoever asks must be allowed to read it.
        if (isset($input['reply_to_message']) && !$user->can(Scope::MailRead)) {
            throw new ApiProblem(403, 'insufficient-scope', 'Answering a message quotes it: this token lacks the scope "mail:read".');
        }
        foreach (['reply_all'] as $field) {
            if (isset($input[$field]) && !\is_bool($input[$field])) {
                throw ApiProblem::invalid($field.': true or false is required.');
            }
        }
        $address = $this->mailbox->address();
        $settings = $this->settings->forAddress($address);
        $draft = new Draft();
        $files = [];
        try {
            if (\is_string($input['reply_to_message'] ?? null)) {
                [$path, $uid] = $this->resolveMessage($input['reply_to_message']);
                $draft = $this->guard(fn (): Draft => $this->composer->prefill(true === ($input['reply_all'] ?? false) ? 'all' : 'reply', $path, $uid, $settings), true);
            }
            if (isset($input['from'])) {
                $from = mb_strtolower(trim(self::text($input, 'from')));
                if ($from !== mb_strtolower($address) && !\in_array($from, $this->composer->senders(), true)) {
                    throw ApiProblem::invalid('from: not an address of this account.');
                }
                $draft->from = $from;
            }
            foreach (['to', 'cc', 'bcc'] as $field) {
                if (isset($input[$field])) {
                    $draft->{$field} = self::recipients($input[$field], $field);
                }
            }
            if (isset($input['subject'])) {
                $draft->subject = mb_substr(trim((string) preg_replace('/[\r\n\0]+/', ' ', self::text($input, 'subject'))), 0, 300);
            }
            if (isset($input['html'], $input['text'])) {
                throw ApiProblem::invalid('Give "html" or "text", not both: the text of an HTML message is made from it.');
            }
            $draft->html = isset($input['html']) ? self::text($input, 'html') : '<p>'.nl2br(htmlspecialchars(self::text($input, 'text')), false).'</p>';
            foreach ($this->attachments($input['attachments'] ?? []) as [$name, $type, $bytes]) {
                $file = tempnam(sys_get_temp_dir(), 'mbx');
                if (false === $file || false === file_put_contents($file, $bytes)) {
                    throw new \RuntimeException('No room for attachments.');
                }
                $files[] = $file;
                $draft->uploads[] = new UploadedFile($file, $name, $type, test: true);
            }
            if (!$send) {
                $uid = $this->composer->save($draft, $settings);
                $drafts = $this->reader->special('\\Drafts');

                return ['id' => null === $drafts ? null : $this->messageId($drafts->path, $uid), 'status' => 'draft'];
            }
            if (!$this->sendLimit->allows($address)) {
                throw new ApiProblem(429, 'send-limited', 'Too many messages sent in the last hour.', ['Retry-After' => '600']);
            }
            $messageId = $this->composer->send($draft, $settings);

            return ['status' => 'sent', 'message_id' => $messageId, 'to' => $draft->to, 'subject' => $draft->subject];
        } catch (ComposeException $e) {
            throw ApiProblem::invalid(strtr($e->getMessage(), array_combine(array_map(static fn (string $k): string => '{'.$k.'}', array_keys($e->parameters)), array_map(strval(...), $e->parameters))), $e);
        } finally {
            array_map(static fn (string $f): bool => @unlink($f), $files);
        }
    }

    // ---- Labels ----------------------------------------------------------------------

    /**
     * @return list<array<string, mixed>>
     */
    public function labels(): array
    {
        return array_map(self::label(...), $this->labels->forOwner($this->mailbox->owner()));
    }

    /**
     * @return array<string, mixed>
     */
    public function createLabel(string $name): array
    {
        $label = new Label($this->mailbox->owner());
        if (1 === preg_match('/[\x00-\x1f\x7f]/', $name)) {
            throw ApiProblem::invalid('name: no control characters.');
        }
        $label->name = trim($name);
        $label->hue = random_int(0, 11);
        $this->check($label);
        if (null !== $this->labels->findByName($this->mailbox->owner(), $label->name)) {
            throw new ApiProblem(409, 'conflict', 'A label with this name already exists.');
        }
        $this->labels->save($label);

        return self::label($label);
    }

    public function deleteLabel(int $id): void
    {
        $label = $this->labels->find($id);
        if (null === $label || $label->owner !== mb_strtolower($this->mailbox->address())) {
            throw ApiProblem::notFound('This label');
        }
        $this->writer->forgetKeyword($label->keyword);
        $this->labels->remove($label);
    }

    // ---- Contacts --------------------------------------------------------------------

    /**
     * @return list<array<string, mixed>>
     */
    public function contacts(string $search): array
    {
        return array_map(self::contact(...), $this->contacts->forOwner($this->mailbox->owner(), $search));
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     */
    public function saveContact(?int $id, array $input): array
    {
        $contact = null === $id ? new Contact($this->mailbox->owner()) : $this->ownContact($id);
        foreach (['address', 'name', 'organization', 'phone', 'notes'] as $field) {
            if (isset($input[$field])) {
                $value = trim(self::text($input, $field));
                $contact->{$field} = 'address' === $field ? mb_strtolower($value) : $value;
            }
        }
        $contact->favorite = \is_bool($input['favorite'] ?? null) ? $input['favorite'] : $contact->favorite;
        $this->check($contact);
        $same = $this->contacts->findOneBy(['owner' => $contact->owner, 'address' => $contact->address]);
        if (null !== $same && $same->id !== $contact->id) {
            throw new ApiProblem(409, 'conflict', 'A contact with this address already exists.');
        }
        $this->contacts->save($contact);

        return self::contact($contact);
    }

    public function deleteContact(int $id): void
    {
        $this->contacts->remove($this->ownContact($id));
    }

    /**
     * @return array<string, mixed>
     */
    public function contactById(int $id): array
    {
        return self::contact($this->ownContact($id));
    }

    // ----------------------------------------------------------------------------------

    private function ownContact(int $id): Contact
    {
        $contact = $this->contacts->find($id);
        if (null === $contact || $contact->owner !== mb_strtolower($this->mailbox->address())) {
            throw ApiProblem::notFound('This contact');
        }

        return $contact;
    }

    private function check(object $entity): void
    {
        $errors = [];
        foreach ($this->validator->validate($entity) as $violation) {
            $errors[] = $violation->getPropertyPath().': '.$violation->getMessage();
        }
        if ([] !== $errors) {
            throw ApiProblem::invalid(implode(' ', $errors));
        }
    }

    private function criteria(string $query): SearchCriteria
    {
        $unknown = SearchQuery::parse($query)->unknown();
        if ([] !== $unknown) {
            throw ApiProblem::invalid('q: not known: '.implode(', ', $unknown).'.');
        }

        return SearchQuery::parse($query)->criteria(fn (string $name): ?string => $this->labels->findByName($this->mailbox->owner(), $name)?->keyword);
    }

    /**
     * @return array{string, string|null}
     */
    private function action(string $action, ?string $target, ApiUser $user): array
    {
        $name = self::ACTIONS[$action] ?? throw ApiProblem::invalid('Unknown action. Known: '.implode(', ', array_keys(self::ACTIONS)).'.');
        if ('delete' === $name && !$user->can(Scope::MailDelete)) {
            throw new ApiProblem(403, 'insufficient-scope', 'This token lacks the scope "mail:delete".');
        }
        if ('move' === $name) {
            return [$name, $this->resolveFolder((string) $target)->path];
        }
        if ('label' === $name || 'unlabel' === $name) {
            $label = ctype_digit((string) $target) ? $this->labels->find((int) $target) : $this->labels->findByName($this->mailbox->owner(), (string) $target);
            if (null === $label || $label->owner !== mb_strtolower($this->mailbox->address())) {
                throw ApiProblem::notFound('This label');
            }

            return [$name, $label->keyword];
        }

        return [$name, null];
    }

    /** A folder by its identifier, or its role: "inbox", "sent"... */
    private function resolveFolder(string $id): FolderView
    {
        $folder = isset(self::ROLES[strtolower($id)]) ? $this->reader->special(self::ROLES[strtolower($id)]) : $this->reader->folder(self::decode($id));

        return $folder ?? throw ApiProblem::notFound('This folder');
    }

    /**
     * @return array{string, int}
     */
    private function resolveMessage(string $id): array
    {
        $parts = explode('.', self::decode($id), 3);
        if (3 !== \count($parts) || !ctype_digit($parts[0]) || !ctype_digit($parts[1]) || null === $this->reader->folder($parts[2])) {
            throw ApiProblem::notFound('This message');
        }
        // The server renumbered the folder: the identifier means nothing now.
        if ($this->mailbox->client()->select($parts[2])->uidValidity !== (int) $parts[1]) {
            throw ApiProblem::notFound('This message');
        }

        return [$parts[2], (int) $parts[0]];
    }

    private function messageId(string $path, int $uid, ?int $validity = null): string
    {
        $validity ??= $this->mailbox->client()->select($path)->uidValidity;

        return self::encode($uid.'.'.$validity.'.'.$path);
    }

    /**
     * @template T
     *
     * @param callable(): T $call
     *
     * @return T
     */
    private function guard(callable $call, bool $lookup = false): mixed
    {
        try {
            return $call();
        } catch (\InvalidArgumentException $e) {
            throw $lookup ? ApiProblem::notFound('This message') : ApiProblem::invalid($e->getMessage(), $e);
        }
    }

    /**
     * @param array<string, Label> $labels
     *
     * @return array<string, mixed>
     */
    private function summary(MessageSummary $m, int $validity, array $labels): array
    {
        return [
            'id' => $this->messageId($m->folder, $m->uid, $validity),
            'folder_id' => self::encode($m->folder),
            'subject' => $m->subject,
            'from' => self::address($m->from),
            'to' => array_map(self::address(...), $m->to),
            'date' => $m->date?->format(\DATE_ATOM),
            'preview' => $m->preview,
            'read' => $m->seen,
            'starred' => $m->flagged,
            'answered' => $m->answered,
            'draft' => $m->draft,
            'has_attachments' => $m->hasAttachments,
            'size' => $m->size,
            'labels' => self::labelNames($m->keywords, $labels),
        ];
    }

    /**
     * @param list<string>         $keywords
     * @param array<string, Label> $labels
     *
     * @return list<string>
     */
    private static function labelNames(array $keywords, array $labels): array
    {
        return array_values(array_filter(array_map(static fn (string $k): ?string => ($labels[$k] ?? $labels[strtolower($k)] ?? null)?->name, $keywords)));
    }

    /**
     * @return array<string, mixed>
     */
    private static function folder(FolderView $f): array
    {
        $role = array_search($f->isInbox() ? 'INBOX' : $f->specialUse, self::ROLES, true);

        return ['id' => self::encode($f->path), 'name' => $f->isInbox() ? 'Inbox' : $f->fullName(), 'role' => false === $role ? null : $role, 'total' => $f->total, 'unread' => $f->unseen];
    }

    /**
     * @return array{name: string, address: string}
     */
    private static function address(Address $a): array
    {
        return ['name' => $a->name, 'address' => $a->address];
    }

    /**
     * @return array<string, mixed>
     */
    private static function label(Label $l): array
    {
        return ['id' => $l->id, 'name' => $l->name];
    }

    /**
     * @return array<string, mixed>
     */
    private static function contact(Contact $c): array
    {
        return ['id' => $c->id, 'address' => $c->address, 'name' => $c->name, 'organization' => $c->organization, 'phone' => $c->phone, 'notes' => $c->notes, 'favorite' => $c->favorite];
    }

    /** "a@x, b@y", ["a@x"] or [{address, name}] */
    private static function recipients(mixed $value, string $field): string
    {
        if (\is_string($value)) {
            return str_replace(["\r", "\n", "\0"], ' ', $value);
        }
        if (!\is_array($value)) {
            throw ApiProblem::invalid($field.': a list of addresses is expected.');
        }
        $list = [];
        foreach ($value as $item) {
            $address = \is_array($item) ? ($item['address'] ?? null) : $item;
            $name = \is_array($item) && \is_string($item['name'] ?? null) ? $item['name'] : '';
            if (!\is_string($address)) {
                throw ApiProblem::invalid($field.': each recipient is an address, or {address, name}.');
            }
            $address = (string) preg_replace('/[\s,;<>"]/', '', $address);
            $name = trim((string) preg_replace('/[\r\n\0",;<>]+/', ' ', $name));
            $list[] = '' === $name ? $address : \sprintf('"%s" <%s>', $name, $address);
        }

        return implode(', ', $list);
    }

    /**
     * @return list<array{string, string, string}>
     */
    private function attachments(mixed $value): array
    {
        if (!\is_array($value) || \count($value) > 50) {
            throw ApiProblem::invalid('attachments: at most 50 files.');
        }
        $files = [];
        foreach ($value as $item) {
            $bytes = \is_array($item) && \is_string($item['content'] ?? null) ? base64_decode($item['content'], true) : false;
            if (!\is_array($item) || false === $bytes || !\is_string($item['filename'] ?? null)) {
                throw ApiProblem::invalid('attachments: each one has a filename and its content in base64.');
            }
            $type = \is_string($item['content_type'] ?? null) && 1 === preg_match('#^[a-z]+/[a-z0-9.+-]+$#i', $item['content_type']) ? $item['content_type'] : 'application/octet-stream';
            $files[] = [mb_substr((string) preg_replace('/[\x00-\x1f\/\\\\]+/', '_', $item['filename']), 0, 200), $type, $bytes];
        }

        return $files;
    }

    /**
     * @param array<string, mixed> $input
     */
    private static function text(array $input, string $field): string
    {
        $value = $input[$field] ?? '';
        if (!\is_string($value)) {
            throw ApiProblem::invalid($field.': a text is expected.');
        }

        return mb_substr(mb_scrub($value), 0, 2_000_000);
    }

    public static function encode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    public static function decode(string $value): string
    {
        return (string) base64_decode(strtr($value, '-_', '+/'), true);
    }
}
