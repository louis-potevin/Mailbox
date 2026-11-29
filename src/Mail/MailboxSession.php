<?php

declare(strict_types=1);

namespace App\Mail;

use App\Mail\Exception\MailSessionExpired;
use App\Security\CredentialVault;
use App\Security\MailUser;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;
use Webklex\PHPIMAP\Client;

/**
 * The IMAP connection of the signed-in user, opened once per request with
 * the password kept in the CredentialVault.
 */
final class MailboxSession
{
    private ?Client $client = null;

    public function __construct(
        private readonly RequestStack $requests,
        private readonly Security $security,
        private readonly ImapConnector $imap,
        private readonly CredentialVault $vault,
    ) {
    }

    public function client(): Client
    {
        if (null !== $this->client) {
            return $this->client;
        }

        $user = $this->security->getUser();
        $request = $this->requests->getCurrentRequest();
        $password = null !== $request ? $this->vault->password($request) : null;
        if (!$user instanceof MailUser || null === $password) {
            // Session or key cookie lost: the user has to sign in again.
            throw new MailSessionExpired();
        }

        return $this->client = $this->imap->connect($user->getAddress(), $password);
    }

    public function __destruct()
    {
        $this->client?->disconnect();
    }
}
