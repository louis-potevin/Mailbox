<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\InvitationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A link to create one account. Only a digest of its code is kept.
 */
#[ORM\Entity(repositoryClass: InvitationRepository::class)]
class Invitation
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 64, unique: true)]
    public string $digest;

    #[ORM\Column(length: 80)]
    public string $note;

    #[ORM\Column(length: 254)]
    public string $createdBy;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $expiresAt;

    #[ORM\Column(length: 254, nullable: true)]
    public ?string $usedBy = null;

    public function __construct(string $code, string $note, string $createdBy)
    {
        $this->digest = hash('sha256', $code);
        $this->note = $note;
        $this->createdBy = $createdBy;
        $this->expiresAt = new \DateTimeImmutable('+14 days');
    }

    public function isUsable(): bool
    {
        return null === $this->usedBy && $this->expiresAt > new \DateTimeImmutable();
    }
}
