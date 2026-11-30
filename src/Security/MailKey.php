<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\HttpFoundation\RequestStack;

/**
 * The key of the signed-in account's messages. It lives in the session,
 * encrypted with a key that only the browser has, and locks each new way in:
 * application passwords, tokens, transfers.
 */
final readonly class MailKey
{
    public const string LOCKED = 'mailbox.locked';

    public function __construct(
        private RequestStack $requests,
        private CredentialVault $vault,
    ) {
    }

    public function current(): ?string
    {
        $request = $this->requests->getMainRequest();

        return null !== $request && $request->hasSession() ? $this->vault->mailKey($request) : null;
    }
}
