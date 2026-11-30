<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\TwoFactorRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Two-step verification of an account: what can confirm a sign-in.
 */
#[ORM\Entity(repositoryClass: TwoFactorRepository::class)]
class TwoFactor
{
    public const array METHODS = ['totp', 'email', 'sms'];

    #[ORM\Id, ORM\Column(length: 254)]
    public string $owner;

    /** Secret of the authenticator application, encrypted (SecretBox). */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    public ?string $totpSecret = null;

    /** Another address than the account's own, which codes are sent to. */
    #[ORM\Column(length: 254, nullable: true)]
    public ?string $email = null;

    /** International format: +33612345678. */
    #[ORM\Column(length: 16, nullable: true)]
    public ?string $phone = null;

    /** @var list<string> digests of the recovery codes left */
    #[ORM\Column(type: Types::JSON)]
    public array $recoveryCodes = [];

    #[ORM\Column(length: 8, nullable: true)]
    public ?string $preferred = null;

    /** Raised to forget every trusted browser. */
    #[ORM\Column]
    public int $trustedVersion = 1;

    /**
     * The mail server holds a password derived from the account's, so the
     * password alone opens nothing outside the web application (MailPassword).
     */
    #[ORM\Column]
    public bool $derivedPassword = false;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $updatedAt;

    public function __construct(string $owner)
    {
        $this->owner = mb_strtolower($owner);
        $this->updatedAt = new \DateTimeImmutable();
    }

    /**
     * @return list<string>
     */
    public function methods(): array
    {
        return array_keys(array_filter(['totp' => null !== $this->totpSecret, 'email' => null !== $this->email, 'sms' => null !== $this->phone]));
    }

    public function isEnabled(): bool
    {
        return [] !== $this->methods();
    }

    public function preferredMethod(): ?string
    {
        $methods = $this->methods();

        return \in_array($this->preferred, $methods, true) ? $this->preferred : $methods[0] ?? null;
    }

    /** "b•••@example.org" */
    public function maskedEmail(): string
    {
        [$local, $domain] = explode('@', (string) $this->email, 2) + ['', ''];

        return mb_substr($local, 0, 1).'•••@'.$domain;
    }

    /** "+33 ••• 78" */
    public function maskedPhone(): string
    {
        return mb_substr((string) $this->phone, 0, 3).' ••• '.mb_substr((string) $this->phone, -2);
    }
}
