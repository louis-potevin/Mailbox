<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\ConnectedAccount;
use App\Entity\TwoFactor;
use OTPHP\TOTP;
use Scheb\TwoFactorBundle\Model\BackupCodeInterface;
use Scheb\TwoFactorBundle\Model\PreferredProviderInterface;
use Scheb\TwoFactorBundle\Model\Totp\TotpConfiguration;
use Scheb\TwoFactorBundle\Model\Totp\TotpConfigurationInterface;
use Scheb\TwoFactorBundle\Model\Totp\TwoFactorInterface;
use Scheb\TwoFactorBundle\Model\TrustedDeviceInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * A signed-in mailbox. There is no user table: the mail server is the only
 * authority on who exists, so a user is just a verified address, with its
 * two-step verification when there is one.
 */
final class MailUser implements UserInterface, TwoFactorInterface, BackupCodeInterface, TrustedDeviceInterface, PreferredProviderInterface
{
    public function __construct(
        private readonly string $address,
        private readonly bool $admin = false,
        private ?TwoFactor $twoFactor = null,
        private ?SecretBox $box = null,
        private ?ConnectedAccount $space = null,
    ) {
    }

    /** Only the identity goes into the session; the rest is loaded again. */
    public function __serialize(): array
    {
        return [$this->address, $this->admin];
    }

    /**
     * @param array{string, bool} $data
     */
    public function __unserialize(array $data): void
    {
        [$this->address, $this->admin] = $data;
        $this->twoFactor = null;
        $this->box = null;
        $this->space = null;
    }

    public function isAdmin(): bool
    {
        return $this->admin;
    }

    /** Who is signed in, whatever the space. */
    public function getAddress(): string
    {
        return $this->address;
    }

    /** The other mailbox being used, or null for the account's own. */
    public function space(): ?ConnectedAccount
    {
        return $this->space;
    }

    /** Address of the mailbox being used. */
    public function mailAddress(): string
    {
        return $this->space->address ?? $this->address;
    }

    /**
     * Owner of contacts, labels, settings...: each space has its own, and
     * nothing of one shows in another.
     */
    public function dataKey(): string
    {
        return $this->space?->dataKey() ?? $this->address;
    }

    public function getUserIdentifier(): string
    {
        return $this->address ?: throw new \LogicException('A user always has an address.');
    }

    public function getRoles(): array
    {
        return $this->admin ? ['ROLE_USER', 'ROLE_ADMIN'] : ['ROLE_USER'];
    }

    public function twoFactor(): ?TwoFactor
    {
        return $this->twoFactor;
    }

    public function hasTwoFactor(): bool
    {
        return $this->twoFactor?->isEnabled() ?? false;
    }

    public function isTotpAuthenticationEnabled(): bool
    {
        return null !== $this->twoFactor?->totpSecret;
    }

    public function getTotpAuthenticationUsername(): string
    {
        return $this->address;
    }

    public function getTotpAuthenticationConfiguration(): ?TotpConfigurationInterface
    {
        $sealed = $this->twoFactor?->totpSecret;
        $secret = null === $sealed ? null : $this->box?->open('totp', $sealed);

        // SHA-1, 6 digits, 30 seconds: what every application supports.
        return null === $secret ? null : new TotpConfiguration($secret, TotpConfiguration::ALGORITHM_SHA1, TOTP::DEFAULT_PERIOD, TOTP::DEFAULT_DIGITS);
    }

    public function isBackupCode(string $code): bool
    {
        return \in_array($this->recoveryDigest($code), $this->twoFactor->recoveryCodes ?? [], true);
    }

    public function invalidateBackupCode(string $code): void
    {
        if (null !== $this->twoFactor) {
            $digest = $this->recoveryDigest($code);
            $this->twoFactor->recoveryCodes = array_values(array_filter($this->twoFactor->recoveryCodes, static fn (string $d): bool => $d !== $digest));
        }
    }

    public function getTrustedTokenVersion(): int
    {
        return $this->twoFactor->trustedVersion ?? 0;
    }

    public function getPreferredTwoFactorProvider(): ?string
    {
        return $this->twoFactor?->preferredMethod();
    }

    private function recoveryDigest(string $code): string
    {
        return $this->box?->digest('recovery', $this->address."\0".self::normalizeCode($code)) ?? '';
    }

    /** Codes are shown in groups; spaces, dashes and case do not matter. */
    public static function normalizeCode(string $code): string
    {
        return strtolower((string) preg_replace('/[^A-Za-z0-9]/', '', $code));
    }
}
