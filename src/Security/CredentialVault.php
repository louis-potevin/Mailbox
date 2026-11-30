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

    public function store(Request $request, Response $response, #[\SensitiveParameter] string $password): void
    {
        $key = sodium_crypto_secretbox_keygen();
        $nonce = random_bytes(\SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ciphertext = sodium_crypto_secretbox($password, $nonce, $key);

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

        return false === $password ? null : $password;
    }

    public function clear(Request $request, Response $response): void
    {
        if ($request->hasSession()) {
            $request->getSession()->remove(self::SESSION_KEY);
        }
        $response->headers->clearCookie(self::COOKIE, '/', null, $request->isSecure(), true, Cookie::SAMESITE_STRICT);
    }
}
