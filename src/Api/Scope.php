<?php

declare(strict_types=1);

namespace App\Api;

/**
 * What a token may do. Nothing else is ever implied.
 */
enum Scope: string
{
    case MailRead = 'mail:read';
    case MailModify = 'mail:modify';
    case MailSend = 'mail:send';
    case MailDelete = 'mail:delete';
    case ContactsRead = 'contacts:read';
    case ContactsWrite = 'contacts:write';

    /** Translation key. */
    public function label(): string
    {
        return match ($this) {
            self::MailRead => 'Read messages and folders',
            self::MailModify => 'Organise: read state, labels, folders, Trash',
            self::MailSend => 'Send messages in your name',
            self::MailDelete => 'Delete messages for good',
            self::ContactsRead => 'Read contacts',
            self::ContactsWrite => 'Change contacts',
        };
    }

    public function isSensitive(): bool
    {
        return self::MailSend === $this || self::MailDelete === $this;
    }

    public function role(): string
    {
        return 'ROLE_SCOPE_'.strtoupper(str_replace(':', '_', $this->value));
    }

    /**
     * Known scopes among these names, in order, once each.
     *
     * @param iterable<mixed> $names
     *
     * @return list<string>
     */
    public static function filter(iterable $names): array
    {
        $names = [...$names];

        return array_values(array_map(static fn (self $s): string => $s->value, array_filter(self::cases(), static fn (self $s): bool => \in_array($s->value, $names, true))));
    }

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return array_column(self::cases(), 'value');
    }
}
