<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\PasskeyRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A passkey of an account. "sealed" holds the keys of the account, locked
 * with a secret that only the passkey can give (WebAuthn "prf"): a copy of
 * the database opens nothing.
 */
#[ORM\Entity(repositoryClass: PasskeyRepository::class)]
#[ORM\Index(columns: ['owner'])]
class Passkey
{
    #[ORM\Id, ORM\Column(length: 24)]
    public string $id;

    /** Of the credential: they can be long. */
    #[ORM\Column(length: 64, unique: true)]
    public string $digest;

    #[ORM\Column(length: 254)]
    public string $owner;

    /** The account, as the browser knows it: says nothing of the address. */
    #[ORM\Column(length: 64)]
    public string $handle;

    #[ORM\Column(length: 80)]
    public string $name;

    #[ORM\Column(type: Types::TEXT)]
    public string $record;

    #[ORM\Column(type: Types::TEXT)]
    public string $sealed;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $usedAt = null;

    public function __construct(string $owner, string $credentialId, string $handle, string $name, string $record, string $sealed)
    {
        $this->id = bin2hex(random_bytes(12));
        $this->owner = mb_strtolower($owner);
        $this->digest = hash('sha256', $credentialId);
        $this->handle = $handle;
        $this->name = mb_substr(trim($name), 0, 80) ?: 'Passkey';
        $this->record = $record;
        $this->sealed = $sealed;
        $this->createdAt = new \DateTimeImmutable();
    }
}
