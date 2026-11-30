<?php

declare(strict_types=1);

namespace App\OAuth;

/**
 * An application that asks for access: what it says of itself.
 */
final readonly class Client
{
    /**
     * @param list<string> $redirectUris
     */
    public function __construct(
        public string $id,
        public string $name,
        public array $redirectUris,
    ) {
    }

    /** Exact match; programs on the user's own machine pick their port (RFC 8252). */
    public function allows(string $redirect): bool
    {
        if (\in_array($redirect, $this->redirectUris, true)) {
            return true;
        }
        $strip = static fn (string $uri): ?string => 1 === preg_match('~^http://(127\.0\.0\.1|\[::1\]|localhost)(?::\d{1,5})?(/.*)?$~', $uri, $m) ? $m[1].($m[2] ?? '/') : null;
        $asked = $strip($redirect);

        return null !== $asked && array_any($this->redirectUris, static fn (string $uri): bool => $strip($uri) === $asked);
    }

    /** Where the answer may be sent: HTTPS, this machine, or an application's own scheme. */
    public static function isSafeRedirect(string $uri): bool
    {
        if (\strlen($uri) > 1000 || 1 === preg_match('/[\x00-\x20\x7f#\\\\]/', $uri)) {
            return false;
        }
        $parts = parse_url($uri);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (false === $parts || isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        return match (true) {
            'https' === $scheme => '' !== ($parts['host'] ?? ''),
            'http' === $scheme => \in_array($parts['host'] ?? '', ['127.0.0.1', '[::1]', 'localhost'], true),
            \in_array($scheme, ['', 'javascript', 'data', 'vbscript', 'file', 'blob', 'about', 'ftp', 'ws', 'wss', 'view-source', 'filesystem'], true) => false,
            default => 1 === preg_match('/^[a-z][a-z0-9+.-]*$/', $scheme),
        };
    }
}
