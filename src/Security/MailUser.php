<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\Security\Core\User\UserInterface;

/**
 * A signed-in mailbox. There is no user table: the mail server is the only
 * authority on who exists, so a user is just a verified address.
 */
final class MailUser implements UserInterface
{
    public function __construct(
        private readonly string $address,
        private readonly bool $admin = false,
    ) {
    }

    public function isAdmin(): bool
    {
        return $this->admin;
    }

    public function getAddress(): string
    {
        return $this->address;
    }

    public function getUserIdentifier(): string
    {
        return $this->address;
    }

    public function getRoles(): array
    {
        return $this->admin ? ['ROLE_USER', 'ROLE_ADMIN'] : ['ROLE_USER'];
    }

    public function eraseCredentials(): void
    {
    }
}
