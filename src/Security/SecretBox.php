<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Encryption and keyed digests with keys derived from APP_SECRET, one per
 * purpose. A copy of the database alone reveals nothing.
 */
final readonly class SecretBox
{
    public function __construct(#[Autowire('%kernel.secret%'), \SensitiveParameter] private string $secret)
    {
    }

    public function seal(string $purpose, #[\SensitiveParameter] string $plain): string
    {
        $nonce = random_bytes(\SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);

        return sodium_bin2base64($nonce.sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($plain, $purpose, $nonce, $this->key($purpose)), \SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
    }

    public function open(string $purpose, string $sealed): ?string
    {
        try {
            $blob = sodium_base642bin($sealed, \SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
        } catch (\SodiumException) {
            return null;
        }
        $size = \SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES;
        if (\strlen($blob) <= $size) {
            return null;
        }
        $plain = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($blob, $size), $purpose, substr($blob, 0, $size), $this->key($purpose));

        return false === $plain ? null : $plain;
    }

    /**
     * As seal(), with a key nobody has without the other secret (a token).
     * Not its plain SHA-256, which the database keeps to find it.
     */
    public function sealWith(string $purpose, #[\SensitiveParameter] string $with, #[\SensitiveParameter] string $plain): string
    {
        return $this->seal($purpose.':'.hash_hmac('sha256', $with, 'seal'), $plain);
    }

    public function openWith(string $purpose, #[\SensitiveParameter] string $with, string $sealed): ?string
    {
        return $this->open($purpose.':'.hash_hmac('sha256', $with, 'seal'), $sealed);
    }

    public function digest(string $purpose, #[\SensitiveParameter] string $value): string
    {
        return sodium_bin2base64(hash_hmac('sha256', $value, $this->key($purpose), true), \SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
    }

    private function key(string $purpose): string
    {
        if (\strlen($this->secret) < 16) {
            throw new \LogicException('APP_SECRET must be set (at least 16 characters).');
        }

        return hash_hkdf('sha256', $this->secret, 32, 'mailbox:'.$purpose);
    }
}
