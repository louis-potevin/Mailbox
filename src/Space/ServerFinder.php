<?php

declare(strict_types=1);

namespace App\Space;

use Symfony\Component\HttpClient\NoPrivateNetworkHttpClient;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Finds the servers of an address: known providers, then the public list that
 * Thunderbird uses (only the domain is sent), then the usual names.
 */
final readonly class ServerFinder
{
    /** Domains offered first when adding a mailbox: the common ones that open with IMAP. */
    public const array SUGGESTED = ['gmail.com', 'icloud.com', 'yahoo.com', 'yahoo.fr', 'orange.fr', 'free.fr', 'sfr.fr', 'laposte.net', 'gmx.com', 'fastmail.com'];

    private const array PROVIDERS = [
        'imap.gmail.com:993 smtp.gmail.com:465' => ['gmail.com', 'googlemail.com'],
        'imap.mail.yahoo.com:993 smtp.mail.yahoo.com:465' => ['yahoo.com', 'yahoo.fr', 'ymail.com', 'rocketmail.com', 'aol.com'],
        'imap.mail.me.com:993 smtp.mail.me.com:587' => ['icloud.com', 'me.com', 'mac.com'],
        'imap.orange.fr:993 smtp.orange.fr:465' => ['orange.fr', 'wanadoo.fr'],
        'imap.free.fr:993 smtp.free.fr:465' => ['free.fr'],
        'imap.sfr.fr:993 smtp.sfr.fr:465' => ['sfr.fr', 'neuf.fr', 'cegetel.net'],
        'imap.laposte.net:993 smtp.laposte.net:465' => ['laposte.net'],
        'imap.bbox.fr:993 smtp.bbox.fr:465' => ['bbox.fr'],
        'imap.gmx.com:993 mail.gmx.com:465' => ['gmx.com', 'gmx.fr'],
        'imap.fastmail.com:993 smtp.fastmail.com:465' => ['fastmail.com', 'fastmail.fm'],
        'imap.zoho.eu:993 smtp.zoho.eu:465' => ['zoho.eu'],
        'imap.zoho.com:993 smtp.zoho.com:465' => ['zoho.com'],
    ];

    /** They only accept their own sign-in page (OAuth), or no IMAP at all. */
    private const array UNSUPPORTED = ['outlook.com', 'outlook.fr', 'hotmail.com', 'hotmail.fr', 'live.com', 'live.fr', 'msn.com', 'proton.me', 'protonmail.com', 'pm.me', 'tuta.com', 'tutanota.com', 'tutamail.com'];

    /** They want a password made for applications. */
    private const array APP_PASSWORDS = ['gmail.com', 'googlemail.com', 'yahoo.com', 'yahoo.fr', 'ymail.com', 'aol.com', 'icloud.com', 'me.com', 'mac.com', 'fastmail.com'];

    private HttpClientInterface $http;

    public function __construct(HttpClientInterface $http)
    {
        $this->http = new NoPrivateNetworkHttpClient($http);
    }

    /**
     * @return array{imapHost: string, imapPort: int, smtpHost: string, smtpPort: int, note: string|null}
     */
    public function find(string $address): array
    {
        $domain = strtolower(substr((string) strrchr($address, '@'), 1));
        $note = match (true) {
            \in_array($domain, self::UNSUPPORTED, true) => 'unsupported',
            \in_array($domain, self::APP_PASSWORDS, true) => 'app-password',
            default => null,
        };
        foreach (self::PROVIDERS as $servers => $domains) {
            if (\in_array($domain, $domains, true)) {
                preg_match('/^(\S+):(\d+) (\S+):(\d+)$/', $servers, $m);

                return ['imapHost' => $m[1] ?? '', 'imapPort' => (int) ($m[2] ?? 993), 'smtpHost' => $m[3] ?? '', 'smtpPort' => (int) ($m[4] ?? 465), 'note' => $note];
            }
        }
        $found = 1 === preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)+$/', $domain) && null === $note ? $this->ask($domain) : null;

        return ($found ?? ['imapHost' => 'imap.'.$domain, 'imapPort' => 993, 'smtpHost' => 'smtp.'.$domain, 'smtpPort' => 465]) + ['note' => $note];
    }

    /**
     * @return array{imapHost: string, imapPort: int, smtpHost: string, smtpPort: int}|null
     */
    private function ask(string $domain): ?array
    {
        foreach (['https://autoconfig.thunderbird.net/v1.1/'.$domain, 'https://autoconfig.'.$domain.'/mail/config-v1.1.xml'] as $url) {
            try {
                $response = $this->http->request('GET', $url, ['timeout' => 3, 'max_duration' => 4, 'max_redirects' => 1]);
                if (200 === $response->getStatusCode()) {
                    $found = self::read(substr($response->getContent(), 0, 200_000));
                    if (null !== $found) {
                        return $found;
                    }
                }
            } catch (ExceptionInterface) {
                // The next one, or the usual names.
            }
        }

        return null;
    }

    /**
     * @return array{imapHost: string, imapPort: int, smtpHost: string, smtpPort: int}|null
     */
    public static function read(string $xml): ?array
    {
        // No document type: no entities.
        if (str_contains($xml, '<!DOCTYPE') || str_contains($xml, '<!ENTITY')) {
            return null;
        }
        $document = new \DOMDocument();
        if (!@$document->loadXML($xml, \LIBXML_NONET)) {
            return null;
        }
        $result = ['imapHost' => '', 'imapPort' => 0, 'smtpHost' => '', 'smtpPort' => 0];
        foreach (['incomingServer' => ['imap', 'imapHost', 'imapPort', [993, 143]], 'outgoingServer' => ['smtp', 'smtpHost', 'smtpPort', [465, 587, 2525]]] as $tag => [$type, $host, $port, $allowed]) {
            foreach ($document->getElementsByTagName($tag) as $server) {
                $name = strtolower(trim($server->getElementsByTagName('hostname')->item(0)->textContent ?? ''));
                $number = (int) ($server->getElementsByTagName('port')->item(0)->textContent ?? 0);
                $socket = trim($server->getElementsByTagName('socketType')->item(0)->textContent ?? '');
                if ('' === $result[$host] && $type === $server->getAttribute('type') && 'plain' !== $socket && \in_array($number, $allowed, true) && 1 === preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)+$/', $name)) {
                    $result[$host] = $name;
                    $result[$port] = $number;
                }
            }
        }

        return '' === $result['imapHost'] || '' === $result['smtpHost'] ? null : $result;
    }
}
