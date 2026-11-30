<?php

declare(strict_types=1);

namespace App\Server;

/** What people may choose before the @. */
final class AddressName
{
    /** Addresses people would trust, or that must exist for the server (RFC 2142). */
    private const array RESERVED = ['abuse', 'account', 'accounts', 'admin', 'administrateur', 'administrator', 'api', 'autoconfig', 'autodiscover', 'billing', 'bounce', 'bounces', 'contact', 'daemon', 'dmarc', 'ftp', 'help', 'helpdesk', 'hostmaster', 'info', 'mail', 'mailbox', 'mailer', 'mailer-daemon', 'marketing', 'moderator', 'news', 'nobody', 'noc', 'no-reply', 'noreply', 'owner', 'password', 'postmaster', 'privacy', 'root', 'sales', 'secure', 'security', 'securite', 'service', 'smtp', 'spam', 'staff', 'support', 'sysadmin', 'system', 'team', 'usenet', 'uucp', 'webmaster', 'www'];

    /** @return string|null why not */
    public static function refusal(string $name): ?string
    {
        return match (true) {
            1 !== preg_match('/^[a-z0-9](?:[a-z0-9._-]{1,28}[a-z0-9])$/', $name) || 1 === preg_match('/[._-]{2}/', $name) => 'Use 3 to 30 letters without accents, digits, dots or dashes.',
            \in_array($name, self::RESERVED, true) || \in_array(str_replace(['.', '_', '-'], '', $name), self::RESERVED, true) => 'This address is not available.',
            default => null,
        };
    }
}
