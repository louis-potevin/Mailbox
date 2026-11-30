<?php

declare(strict_types=1);

namespace App\Mail;

use App\Api\ApiUser;
use App\Entity\ConnectedAccount;
use App\Imap\ImapClient;
use App\Mail\Exception\InvalidCredentials;
use App\Mail\Exception\MailSessionExpired;
use App\Mail\Exception\SpaceClosed;
use App\Security\AccountKeys;
use App\Security\Credentials;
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
        private readonly Credentials $credentials,
        private readonly AccountKeys $keys,
    ) {
    }

    public function client(): ImapClient
    {
        if (null !== $this->client) {
            return $this->client;
        }

        $space = $this->user()->space();
        try {
            return $this->client = null === $space ? $this->imap->connect($this->address(), $this->password()) : $this->imap->connectTo($space, $this->password());
        } catch (InvalidCredentials $e) {
            // The password changed, or the account was disabled.
            throw null === $space ? new MailSessionExpired() : new SpaceClosed($space, 'This mailbox refused its password. Enter it again.', $e);
        } catch (\InvalidArgumentException $e) {
            throw new SpaceClosed($space, $e->getMessage(), $e);
        }
    }

    /** Address of the mailbox being used. */
    public function address(): string
    {
        return $this->user()->mailAddress();
    }

    /** Owner of contacts, labels and settings of this mailbox. */
    public function owner(): string
    {
        return $this->user()->dataKey();
    }

    public function space(): ?ConnectedAccount
    {
        return $this->user()->space();
    }

    private function user(): MailUser
    {
        $user = $this->security->getUser();

        return $user instanceof MailUser ? $user : throw new MailSessionExpired();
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
        $space = $this->user()->space();
        if (null !== $space && null !== $request) {
            return $this->keys->unseal($this->credentials->key($request, $this->user()->getAddress()), $space->secret)
                ?? throw new SpaceClosed($space, 'Your password was reset: enter the password of this mailbox again.');
        }
        $password = null !== $request ? $this->vault->mailPassword($request) : null;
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
