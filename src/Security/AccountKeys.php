<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\AccountKey;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The key of an account, for the passwords of its other mailboxes.
 *
 * It is random, and kept wrapped with a key made from the account's password
 * (Argon2id) and from APP_SECRET: a copy of the database and of the server's
 * files opens nothing without the password. Changing the password only wraps
 * it again; a password reset by an administrator loses it, and the other
 * mailboxes ask for their passwords again.
 */
final readonly class AccountKeys
{
    public function __construct(
        private EntityManagerInterface $em,
        private SecretBox $box,
    ) {
    }

    /** The account's key; a new one if there is none, or if it cannot be opened. */
    public function open(string $owner, #[\SensitiveParameter] string $password): string
    {
        $row = $this->em->find(AccountKey::class, mb_strtolower($owner));
        if (null !== $row) {
            $key = $this->box->openWith('account-key', self::stretch($password, $row->salt), $row->wrapped);
            if (null !== $key) {
                return $key;
            }
        }
        $key = random_bytes(32);
        $this->wrap($owner, $password, $key);

        return $key;
    }

    public function wrap(string $owner, #[\SensitiveParameter] string $password, #[\SensitiveParameter] string $key): void
    {
        $row = $this->em->find(AccountKey::class, mb_strtolower($owner)) ?? new AccountKey($owner);
        $row->salt = bin2hex(random_bytes(\SODIUM_CRYPTO_PWHASH_SALTBYTES));
        $row->wrapped = $this->box->sealWith('account-key', self::stretch($password, $row->salt), $key);
        $this->em->persist($row);
        $this->em->flush();
    }

    public function seal(#[\SensitiveParameter] string $key, #[\SensitiveParameter] string $plain): string
    {
        return $this->box->sealWith('account-secret', $key, $plain);
    }

    public function unseal(#[\SensitiveParameter] string $key, string $sealed): ?string
    {
        return $this->box->openWith('account-secret', $key, $sealed);
    }

    private static function stretch(#[\SensitiveParameter] string $password, string $salt): string
    {
        return sodium_crypto_pwhash(32, $password, sodium_hex2bin($salt), \SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE, \SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE, \SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13);
    }
}
