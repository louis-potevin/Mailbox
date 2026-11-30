<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\ConnectedAccount;
use App\Repository\ConnectedAccountRepository;
use App\Repository\TwoFactorRepository;
use App\Space\SpaceRequest;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * Turns an address into a user. Whether the address exists is decided by the
 * mail server when the password is checked (see ImapAuthenticator).
 *
 * @implements UserProviderInterface<MailUser>
 */
final readonly class MailUserProvider implements UserProviderInterface
{
    /** @var list<string> */
    private array $admins;

    /**
     * @param list<string> $admins addresses with the ROLE_ADMIN role (MAILBOX_ADMINS)
     */
    public function __construct(
        #[Autowire(param: 'mailbox.admins')] array $admins,
        private TwoFactorRepository $twoFactor,
        private SecretBox $box,
        private ConnectedAccountRepository $accounts,
        private RequestStack $requests,
    ) {
        $this->admins = array_values(array_filter(array_map(static fn (string $a): string => mb_strtolower(trim($a)), $admins)));
    }

    public function loadUserByIdentifier(string $identifier): MailUser
    {
        $address = mb_strtolower($identifier);

        return new MailUser($address, \in_array($address, $this->admins, true), $this->twoFactor->forOwner($address), $this->box, $this->space($address));
    }

    private function space(string $address): ?ConnectedAccount
    {
        $request = $this->requests->getMainRequest();
        $id = $request instanceof SpaceRequest ? $request->space() : null;
        $account = null === $id ? null : $this->accounts->own($address, $id);

        return ConnectedAccount::SPACE === $account?->mode ? $account : null;
    }

    public function refreshUser(UserInterface $user): MailUser
    {
        if (!$user instanceof MailUser) {
            throw new UnsupportedUserException(\sprintf('Unsupported user class "%s".', $user::class));
        }

        // Roles follow the configuration, even for an open session.
        return $this->loadUserByIdentifier($user->getUserIdentifier());
    }

    public function supportsClass(string $class): bool
    {
        return MailUser::class === $class;
    }
}
