<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the IMAP password between requests without storing it in clear.
 *
 * The password is encrypted with a random key: the ciphertext goes into the
 * server-side session and the key into an HttpOnly cookie. Neither the
 * session files nor the cookie alone are enough to recover the password.
 */
final class CredentialVault
{
    public const string COOKIE = 'mailbox_key';
    private const string SESSION_KEY = 'mailbox.credentials';

    /**
     * @param string|null $accountKey see AccountKeys; null to keep the one of the session
     */
    public function store(Request $request, Response $response, #[\SensitiveParameter] string $password, #[\SensitiveParameter] ?string $accountKey = null, #[\SensitiveParameter] ?string $mailKey = null): void
    {
        $mailKey ??= $this->mailKey($request);
        $accountKey ??= $this->accountKey($request);
        $session = $this->read($request)['s'] ?? null;
        $payload = (string) json_encode(['m' => $mailKey, 's' => $session, 'p' => $password, 'k' => null === $accountKey ? null : sodium_bin2base64($accountKey, \SODIUM_BASE64_VARIANT_ORIGINAL)]);
        $key = sodium_crypto_secretbox_keygen();
        $nonce = random_bytes(\SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ciphertext = sodium_crypto_secretbox($payload, $nonce, $key);

        $request->getSession()->set(self::SESSION_KEY, sodium_bin2base64($nonce.$ciphertext, \SODIUM_BASE64_VARIANT_ORIGINAL));
        $response->headers->setCookie(Cookie::create(self::COOKIE)
            ->withValue(sodium_bin2base64($key, \SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING))
            ->withHttpOnly(true)
            ->withSecure($request->isSecure())
            ->withSameSite(Cookie::SAMESITE_STRICT)
            ->withPath('/'));

        sodium_memzero($key);
    }

    /**
     * The password of the current session, or null when either half is
     * missing or does not match (the user must sign in again).
     */
    public function password(Request $request): ?string
    {
        $password = $this->read($request)['p'] ?? '';

        // None when a passkey opened the session.
        return '' === $password ? null : $password;
    }

    public function accountKey(Request $request): ?string
    {
        $key = $this->read($request)['k'] ?? null;

        return null === $key ? null : sodium_base642bin($key, \SODIUM_BASE64_VARIANT_ORIGINAL);
    }

    /** The key of the messages (App\Server\MailServerAgent::openMailKey); null when they are locked. */
    public function mailKey(Request $request): ?string
    {
        return $this->read($request)['m'] ?? null;
    }

    public function setMailKey(Request $request, #[\SensitiveParameter] string $mailKey): void
    {
        $this->change($request, ['m' => $mailKey]);
    }

    /**
     * A password of the mail server for this session alone: random, quick to
     * check, and refused as soon as the session ends.
     */
    public function setSessionPassword(Request $request, #[\SensitiveParameter] string $password): void
    {
        $this->change($request, ['s' => $password]);
    }

    /**
     * @param array<string, string> $values
     */
    private function change(Request $request, #[\SensitiveParameter] array $values): void
    {
        $data = $this->read($request);
        $key = $this->key($request);
        if (null === $data || null === $key) {
            return;
        }
        $nonce = random_bytes(\SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $request->getSession()->set(self::SESSION_KEY, sodium_bin2base64($nonce.sodium_crypto_secretbox((string) json_encode($values + $data), $nonce, $key), \SODIUM_BASE64_VARIANT_ORIGINAL));
    }

    /** What the mail server is given: the session's password, or the account's. */
    public function mailPassword(Request $request): ?string
    {
        return $this->read($request)['s'] ?? $this->password($request);
    }

    private function key(Request $request): ?string
    {
        try {
            $key = sodium_base642bin((string) $request->cookies->get(self::COOKIE), \SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
        } catch (\SodiumException) {
            return null;
        }

        return \SODIUM_CRYPTO_SECRETBOX_KEYBYTES === \strlen($key) ? $key : null;
    }

    /**
     * @return array{p: string, k: string|null, s: string|null, m: string|null}|null
     */
    private function read(Request $request): ?array
    {
        $stored = $request->hasSession() ? $request->getSession()->get(self::SESSION_KEY) : null;
        $cookie = $request->cookies->get(self::COOKIE);
        if (!\is_string($stored) || !\is_string($cookie)) {
            return null;
        }

        try {
            $blob = sodium_base642bin($stored, \SODIUM_BASE64_VARIANT_ORIGINAL);
            $key = sodium_base642bin($cookie, \SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
        } catch (\SodiumException) {
            return null;
        }
        if (\SODIUM_CRYPTO_SECRETBOX_KEYBYTES !== \strlen($key) || \strlen($blob) <= \SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            return null;
        }

        $nonce = substr($blob, 0, \SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $password = sodium_crypto_secretbox_open(substr($blob, \SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $nonce, $key);
        sodium_memzero($key);

        $data = false === $password ? null : json_decode($password, true);

        return \is_array($data) && \is_string($data['p'] ?? null) ? ['p' => $data['p'], 'k' => \is_string($data['k'] ?? null) ? $data['k'] : null, 's' => \is_string($data['s'] ?? null) ? $data['s'] : null, 'm' => \is_string($data['m'] ?? null) ? $data['m'] : null] : null;
    }

    public function clear(Request $request, Response $response): void
    {
        if ($request->hasSession()) {
            $request->getSession()->remove(self::SESSION_KEY);
        }
        $response->headers->clearCookie(self::COOKIE, '/', null, $request->isSecure(), true, Cookie::SAMESITE_STRICT);
    }
}
