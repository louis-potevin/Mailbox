<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * Turns an address into a user. Whether the address exists is decided by the
 * mail server when the password is checked (see ImapAuthenticator).
 *
 * @implements UserProviderInterface<MailUser>
 */
final class MailUserProvider implements UserProviderInterface
{
    public function loadUserByIdentifier(string $identifier): MailUser
    {
        return new MailUser(mb_strtolower($identifier));
    }

    public function refreshUser(UserInterface $user): MailUser
    {
        if (!$user instanceof MailUser) {
            throw new UnsupportedUserException(sprintf('Unsupported user class "%s".', $user::class));
        }

        return $user;
    }

    public function supportsClass(string $class): bool
    {
        return MailUser::class === $class;
    }
}
