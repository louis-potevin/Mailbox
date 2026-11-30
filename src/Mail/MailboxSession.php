<?php

declare(strict_types=1);

namespace App\Mail;

use App\Api\ApiUser;
use App\Imap\ImapClient;
use App\Mail\Exception\InvalidCredentials;
use App\Mail\Exception\MailSessionExpired;
use App\Security\CredentialVault;
use App\Security\MailUser;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * The IMAP connection of the signed-in user, opened once per request with
 * the password kept in the CredentialVault.
 */
final class MailboxSession
{
    private ?ImapClient $client = null;

    public function __construct(
        private readonly RequestStack $requests,
        private readonly Security $security,
        private readonly ImapConnector $imap,
        private readonly CredentialVault $vault,
    ) {
    }

    public function client(): ImapClient
    {
        if (null !== $this->client) {
            return $this->client;
        }

        try {
            return $this->client = $this->imap->connect($this->address(), $this->password());
        } catch (InvalidCredentials) {
            // The password changed, or the account was disabled.
            throw new MailSessionExpired();
        }
    }

    public function address(): string
    {
        $user = $this->security->getUser();
        if (!$user instanceof MailUser) {
            throw new MailSessionExpired();
        }

        return $user->getAddress();
    }

    /**
     * The password, for SMTP submission. Never stored anywhere else.
     */
    public function password(): string
    {
        $request = $this->requests->getCurrentRequest();
        $api = null !== $request ? ApiUser::of($request) : null;
        if (null !== $api) {
            return $api->password();
        }
        $password = null !== $request ? $this->vault->password($request) : null;
        if (null === $password) {
            // Session or key cookie lost: the user has to sign in again.
            throw new MailSessionExpired();
        }

        return $password;
    }

    public function __destruct()
    {
        $this->client?->logout();
    }
}
