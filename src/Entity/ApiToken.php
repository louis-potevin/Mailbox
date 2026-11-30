<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ApiTokenRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Access of a program to an account: a token its owner created, or an
 * application they connected (OAuth).
 *
 * The token itself is not kept. It opens $sealed, which holds the mail server
 * password made for it: a copy of this table opens no mailbox.
 */
#[ORM\Entity(repositoryClass: ApiTokenRepository::class)]
#[ORM\Index(columns: ['owner'])]
class ApiToken
{
    #[ORM\Id, ORM\Column(length: 40)]
    public string $id;

    #[ORM\Column(length: 254)]
    public string $owner;

    #[ORM\Column(length: 80)]
    public string $name;

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    public array $scopes;

    #[ORM\Column(length: 64, unique: true)]
    public string $digest = '';

    /** Last characters, to recognise it in a list. */
    #[ORM\Column(length: 8)]
    public string $hint = '';

    #[ORM\Column(type: Types::TEXT)]
    public string $sealed = '';

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $expiresAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $usedAt = null;

    #[ORM\Column(length: 45, nullable: true)]
    public ?string $usedFrom = null;

    // ---- Connected applications (OAuth)

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    public ?string $clientId = null;

    /** What the token is for (RFC 8707): refused elsewhere. */
    #[ORM\Column(length: 300, nullable: true)]
    public ?string $resource = null;

    #[ORM\Column(length: 64, nullable: true, unique: true)]
    public ?string $refreshDigest = null;

    /** Seen again, it was stolen: the whole access ends. */
    #[ORM\Column(length: 64, nullable: true)]
    public ?string $previousRefreshDigest = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    public ?string $refreshSealed = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $refreshExpiresAt = null;

    /**
     * @param list<string> $scopes
     */
    public function __construct(string $owner, string $name, array $scopes)
    {
        $this->id = bin2hex(random_bytes(12));
        $this->owner = mb_strtolower($owner);
        $this->name = $name;
        $this->scopes = $scopes;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function isOAuth(): bool
    {
        return null !== $this->clientId;
    }

    public function isExpired(): bool
    {
        return null !== $this->expiresAt && $this->expiresAt <= new \DateTimeImmutable();
    }
}
