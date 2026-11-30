<?php

declare(strict_types=1);

namespace App\Api;

/**
 * Description of the REST API (OpenAPI 3.1): what /api/openapi.json gives,
 * and what the reference pages show. A test compares it to the routes.
 */
final readonly class OpenApi
{
    public function __construct(private PublicUrl $url)
    {
    }

    /**
     * @return array<string, array{title: string, operations: list<array<string, mixed>>}>
     */
    public static function groups(): array
    {
        $folder = ['folder', 'query', 'Folder: `inbox`, `drafts`, `sent`, `archive`, `junk`, `trash`, or an identifier.', 'inbox'];
        $id = static fn (string $what): array => ['id', 'path', 'Identifier of the '.$what.'.', null];
        $message = '{"id": "MTIuMTc5…", "folder_id": "SU5CT1g", "subject": "Dinner on Saturday?", "from": {"name": "Camille Durand", "address": "camille@example.org"}, "to": [{"name": "", "address": "you@example.org"}], "date": "2026-11-30T05:08:00+01:00", "preview": "We thought of the little Italian place…", "read": false, "starred": false, "answered": false, "draft": false, "has_attachments": false, "size": 1840, "labels": ["Family"]}';

        return [
            'account' => ['title' => 'Account', 'operations' => [
                self::op('GET', '/me', 'Account and token', 'Whose mailbox this is, its storage, and what the token may do.', null, [], null, '{"address": "you@example.org", "name": "You", "storage": {"used": 1048576, "limit": 2147483648}, "token": {"name": "Backup", "scopes": ["mail:read"], "expires_at": null}}'),
            ]],
            'folders' => ['title' => 'Folders', 'operations' => [
                self::op('GET', '/folders', 'List folders', 'All folders, with their numbers of messages.', Scope::MailRead, [], null, '{"data": [{"id": "SU5CT1g", "name": "Inbox", "role": "inbox", "total": 128, "unread": 3}]}'),
                self::op('POST', '/folders', 'Create a folder', 'In `parent_id`, or at the top.', Scope::MailModify, [], '{"name": "Invoices", "parent_id": null}', '{"id": "SW52b2ljZXM", "name": "Invoices"}', 201),
                self::op('PATCH', '/folders/{id}', 'Rename a folder', 'Its identifier changes with its name.', Scope::MailModify, [$id('folder')], '{"name": "Receipts"}', '{"id": "UmVjZWlwdHM", "name": "Receipts"}'),
                self::op('DELETE', '/folders/{id}', 'Delete a folder', 'With the messages it holds.', Scope::MailDelete, [$id('folder')], null, null, 204),
                self::op('POST', '/folders/{id}/empty', 'Empty Trash', 'Deletes every message of Trash for good.', Scope::MailDelete, [['id', 'path', '`trash`.', null]], null, '{"deleted": 240}'),
                self::op('GET', '/folders/{id}/senders', 'Who fills a folder', 'Senders by number of messages, over the 20,000 most recent.', Scope::MailRead, [$id('folder'), ['limit', 'query', 'At most 500.', '50']], null, '{"messages": 8000, "size": 52428800, "partial": false, "senders": [{"address": "news@example.org", "name": "News", "messages": 412, "unread": 380, "size": 9437184, "latest": "2026-11-30T08:00:00+00:00", "unsubscribe": "https://example.org/u/1"}]}'),
            ]],
            'messages' => ['title' => 'Messages', 'operations' => [
                self::op('GET', '/messages', 'List and search', 'Newest first. `q` takes words and the operators of the search box: `from:` `to:` `subject:` `label:` `is:unread` `is:starred` `has:attachment` `has:unsubscribe` `before:` `after:` `older_than:30d` `newer_than:7d` `larger:5M`.', Scope::MailRead, [$folder, ['q', 'query', 'Search.', ''], ['limit', 'query', '1 to 100.', '25'], ['cursor', 'query', '`next_cursor` of the previous page.', '']], null, '{"data": ['.$message.'], "total": 128, "next_cursor": "NDUuMjU"}'),
                self::op('GET', '/messages/{id}', 'Read a message', 'Text, and the list of attachments; `html=1` adds the cleaned HTML. Does not mark it as read.', Scope::MailRead, [$id('message'), ['html', 'query', '`1` to include the HTML.', '0']], null, '{"id": "MTIuMTc5…", "subject": "Dinner on Saturday?", "sender_verified": true, "text": "We thought of…", "html": null, "attachments": [{"index": 0, "filename": "menu.pdf", "content_type": "application/pdf", "size": 48213}]}'),
                self::op('GET', '/messages/{id}/raw', 'Original message', 'As received (`message/rfc822`).', Scope::MailRead, [$id('message')], null, null),
                self::op('GET', '/messages/{id}/attachments/{index}', 'Download an attachment', 'Its bytes.', Scope::MailRead, [$id('message'), ['index', 'path', 'Position in `attachments`.', null]], null, null),
                self::op('POST', '/messages/actions', 'Act on messages', 'On up to 1000 `ids`, or on everything that matches `q` in a `folder`, however many (`dry_run` only counts). Actions: '.implode(', ', array_map(static fn (string $a): string => '`'.$a.'`', array_keys(MailApi::ACTIONS))).'. `target` is the folder or the label. `delete` works in Trash, and needs `mail:delete`. Moving changes identifiers: `new_ids` gives those of `ids`.', Scope::MailModify, [], '{"folder": "inbox", "q": "has:unsubscribe older_than:1y", "action": "trash", "dry_run": true}', '{"matched": 2668, "applied": false, "new_ids": {}}'),
                self::op('DELETE', '/messages/{id}', 'Move to Trash', '`permanent=1` deletes for good a message that is in Trash (needs `mail:delete`).', Scope::MailModify, [$id('message'), ['permanent', 'query', '`1` to delete for good.', '0']], null, null, 204),
            ]],
            'sending' => ['title' => 'Sending', 'operations' => [
                self::op('POST', '/messages', 'Send a message', 'In the name of the account. `html` or `text`; attachments in base64, 25 MB in all. `reply_to_message` fills in recipients, subject and quote. Send an `Idempotency-Key` header to try again safely. `from` is one of the account’s addresses. Give `html` or `text`, not both. How many messages an hour depends on the plan.', Scope::MailSend, [['Idempotency-Key', 'header', '8 to 200 characters, unique per message.', null]], '{"to": ["camille@example.org"], "subject": "Dinner", "text": "See you on Saturday!", "attachments": [{"filename": "menu.txt", "content_type": "text/plain", "content": "UGl6emE="}]}', '{"status": "sent", "message_id": "4f6c@example.org", "to": "camille@example.org", "subject": "Dinner"}', 201),
                self::op('POST', '/drafts', 'Save a draft', 'Same body. The message waits in Drafts.', Scope::MailModify, [], '{"to": ["camille@example.org"], "subject": "Dinner", "text": "See you…"}', '{"id": "NS4xNzk…", "status": "draft"}', 201),
            ]],
            'labels' => ['title' => 'Labels', 'operations' => [
                self::op('GET', '/labels', 'List labels', '', Scope::MailRead, [], null, '{"data": [{"id": 4, "name": "Family"}]}'),
                self::op('POST', '/labels', 'Create a label', '', Scope::MailModify, [], '{"name": "Work"}', '{"id": 5, "name": "Work"}', 201),
                self::op('DELETE', '/labels/{id}', 'Delete a label', 'And take it off every message.', Scope::MailModify, [$id('label')], null, null, 204),
            ]],
            'contacts' => ['title' => 'Contacts', 'operations' => [
                self::op('GET', '/contacts', 'List contacts', '', Scope::ContactsRead, [['q', 'query', 'Name, address or organisation.', '']], null, '{"data": [{"id": 9, "address": "camille@example.org", "name": "Camille Durand", "organization": "", "phone": "", "notes": "", "favorite": true}]}'),
                self::op('POST', '/contacts', 'Add a contact', '', Scope::ContactsWrite, [], '{"address": "lea@example.org", "name": "Léa"}', '{"id": 10, "address": "lea@example.org", "name": "Léa", "organization": "", "phone": "", "notes": "", "favorite": false}', 201),
                self::op('GET', '/contacts/{id}', 'Read a contact', '', Scope::ContactsRead, [$id('contact')], null, '{"id": 10, "address": "lea@example.org", "name": "Léa", "organization": "", "phone": "", "notes": "", "favorite": false}'),
                self::op('PATCH', '/contacts/{id}', 'Change a contact', 'Only the given fields.', Scope::ContactsWrite, [$id('contact')], '{"phone": "+33612345678"}', '{"id": 10, "address": "lea@example.org", "name": "Léa", "organization": "", "phone": "+33612345678", "notes": "", "favorite": false}'),
                self::op('DELETE', '/contacts/{id}', 'Delete a contact', '', Scope::ContactsWrite, [$id('contact')], null, null, 204),
            ]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function document(string $title): array
    {
        $paths = [];
        foreach (self::groups() as $group) {
            foreach ($group['operations'] as $op) {
                $json = static fn (?string $text): array => null === $text ? [] : ['content' => ['application/json' => ['schema' => self::schema(json_decode($text)), 'example' => json_decode($text, true)]]];
                $responses = [(string) $op['status'] => ['description' => 'Success'] + $json($op['response'])];
                foreach ([401 => 'Missing or wrong token', 409 => 'Already exists', 413 => 'Too large', 415 => 'Not JSON', 403 => 'Missing scope', 404 => 'Not found', 422 => 'Invalid', 429 => 'Too many requests'] as $status => $text) {
                    $responses[(string) $status] = ['description' => $text, 'content' => ['application/problem+json' => ['schema' => ['$ref' => '#/components/schemas/Problem']]]];
                }
                $paths[$op['path']][strtolower($op['method'])] = array_filter([
                    'operationId' => $op['id'],
                    'summary' => $op['title'],
                    'description' => $op['description'],
                    'tags' => [$group['title']],
                    'security' => [['token' => null === $op['scope'] ? [] : [$op['scope']]]],
                    'parameters' => array_map(static fn (array $p): array => ['name' => $p[0], 'in' => $p[1], 'description' => $p[2], 'required' => 'path' === $p[1], 'schema' => ['type' => \in_array($p[0], ['limit', 'index'], true) ? 'integer' : 'string'] + (null === $p[3] || '' === $p[3] ? [] : ['default' => ctype_digit((string) $p[3]) ? (int) $p[3] : $p[3]])], $op['parameters']),
                    'requestBody' => null === $op['body'] ? null : ['required' => true] + $json($op['body']),
                    'responses' => $responses,
                ], static fn (mixed $v): bool => null !== $v && '' !== $v && [] !== $v);
            }
        }

        return [
            'openapi' => '3.1.1',
            'info' => ['title' => $title.' API', 'version' => '1.0.0', 'description' => 'Read, organise and send mail. See '.$this->url->base().'/docs/api'],
            'servers' => [['url' => $this->url->api()]],
            'paths' => $paths,
            'components' => [
                'securitySchemes' => ['token' => ['type' => 'http', 'scheme' => 'bearer', 'description' => 'Created in Settings › Developers, or obtained with OAuth 2.1. Scopes: '.implode(', ', Scope::all())]],
                'schemas' => ['Problem' => ['type' => 'object', 'description' => 'RFC 9457', 'properties' => ['type' => ['type' => 'string', 'format' => 'uri'], 'title' => ['type' => 'string'], 'status' => ['type' => 'integer'], 'detail' => ['type' => 'string']], 'required' => ['type', 'title', 'status']]],
            ],
        ];
    }

    /**
     * @param list<array{0: string, 1: string, 2: string, 3: string|null}> $parameters
     *
     * @return array<string, mixed>
     */
    private static function op(string $method, string $path, string $title, string $description, ?Scope $scope, array $parameters, ?string $body, ?string $response, int $status = 200): array
    {
        return ['id' => strtolower(trim((string) preg_replace('/[^a-z]+/i', '_', $title), '_')), 'method' => $method, 'path' => $path, 'title' => $title, 'description' => $description, 'scope' => $scope?->value, 'parameters' => $parameters, 'body' => $body, 'response' => $response, 'status' => $status];
    }

    /**
     * Types of an example. Nothing is required: fields may be added or left out.
     *
     * @return array<string, mixed>
     */
    private static function schema(mixed $example): array
    {
        return match (true) {
            $example instanceof \stdClass => ['type' => 'object', 'properties' => array_map(self::schema(...), get_object_vars($example)) ?: new \stdClass()],
            \is_array($example) => ['type' => 'array', 'items' => [] === $example ? new \stdClass() : self::schema($example[0])],
            \is_bool($example) => ['type' => 'boolean'],
            \is_int($example) => ['type' => 'integer'],
            \is_float($example) => ['type' => 'number'],
            null === $example => ['type' => ['string', 'null']],
            default => ['type' => 'string'],
        };
    }
}
