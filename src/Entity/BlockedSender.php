<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\BlockedSenderRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A blocked address or domain, for one user (owner set) or for the whole
 * instance (owner null, managed by administrators).
 *
 * The mail server enforces them: instance-wide entries are rejected by
 * Postfix during the SMTP dialogue, per-user entries are filed by Sieve.
 */
#[ORM\Entity(repositoryClass: BlockedSenderRepository::class)]
#[ORM\UniqueConstraint(columns: ['owner', 'pattern'])]
class BlockedSender
{
    public const ACTIONS = ['junk', 'discard', 'reject'];

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    /** Null for an instance-wide entry. */
    #[ORM\Column(length: 254, nullable: true)]
    public ?string $owner;

    /** "someone@example.org" or "@example.org" for a whole domain. */
    #[ORM\Column(length: 254)]
    #[Assert\NotBlank(message: 'Enter an address or a domain.')]
    #[Assert\Regex(pattern: '/^([^@\s<>"]+@|@)?[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$/i', message: 'Enter an address (name@example.org) or a domain (@example.org).')]
    public string $pattern = '';

    /** junk: filed in Junk; discard: dropped silently; reject: refused at SMTP (instance only). */
    #[ORM\Column(length: 10)]
    #[Assert\Choice(choices: self::ACTIONS)]
    public string $action = 'junk';

    #[ORM\Column(length: 200)]
    #[Assert\Length(max: 200)]
    public string $note = '';

    #[ORM\Column(length: 254)]
    public string $createdBy;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $createdAt;

    public function __construct(?string $owner, string $createdBy)
    {
        $this->owner = null === $owner ? null : mb_strtolower($owner);
        $this->createdBy = mb_strtolower($createdBy);
        $this->createdAt = new \DateTimeImmutable();
    }

    public function setPattern(string $pattern): void
    {
        $pattern = mb_strtolower(trim($pattern));
        // "example.org" alone means the domain.
        if (!str_contains($pattern, '@') && str_contains($pattern, '.')) {
            $pattern = '@'.$pattern;
        }
        $this->pattern = $pattern;
    }

    public function isDomain(): bool
    {
        return str_starts_with($this->pattern, '@');
    }

    public function matches(string $address): bool
    {
        $address = mb_strtolower($address);

        return $this->isDomain() ? str_ends_with($address, $this->pattern) : $address === $this->pattern;
    }
}
