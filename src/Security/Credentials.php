<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/** Follows a change of the password in an open session. */
final readonly class Credentials
{
    public function __construct(
        private CredentialVault $vault,
        private AccountKeys $keys,
    ) {
    }

    /**
     * @param string $password as the mail server now wants it
     */
    public function change(Request $request, Response $response, string $owner, #[\SensitiveParameter] string $password): void
    {
        $key = $this->key($request, $owner);
        $this->keys->wrap($owner, $password, $key);
        $this->vault->store($request, $response, $password, $key);
    }

    /** The account's key: of the session, or opened now for an older one. */
    public function key(Request $request, string $owner): string
    {
        $key = $this->vault->accountKey($request);
        if (null !== $key) {
            return $key;
        }

        return $this->keys->open($owner, $this->vault->password($request) ?? throw new \App\Mail\Exception\MailSessionExpired());
    }
}
