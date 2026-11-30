<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ConnectedAccountRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A mailbox somewhere else, opened from here: a space of its own, or only the
 * source of a transfer.
 */
#[ORM\Entity(repositoryClass: ConnectedAccountRepository::class)]
#[ORM\UniqueConstraint(columns: ['owner', 'address', 'mode'])]
class ConnectedAccount
{
    public const string SPACE = 'space';
    public const string SOURCE = 'source';

    #[ORM\Id, ORM\Column(length: 16)]
    public string $id;

    /** Who connected it (their address here). */
    #[ORM\Column(length: 254)]
    public string $owner;

    #[ORM\Column(length: 8)]
    public string $mode = self::SPACE;

    #[ORM\Column(length: 254)]
    #[Assert\NotBlank, Assert\Email(message: 'Enter a valid address.')]
    public string $address = '';

    /** Name of the space: "Work". */
    #[ORM\Column(length: 40)]
    #[Assert\Length(max: 40)]
    public string $label = '';

    /** Its colour, one of the twelve hues. */
    #[ORM\Column]
    #[Assert\Range(min: 0, max: 11)]
    public int $hue = 8;

    #[ORM\Column(length: 254)]
    #[Assert\NotBlank]
    public string $username = '';

    #[ORM\Column(length: 254)]
    #[Assert\NotBlank, Assert\Regex(pattern: self::HOST, message: 'Enter the name of a server.')]
    public string $imapHost = '';

    #[ORM\Column]
    #[Assert\Choice(choices: [993, 143], message: 'IMAP uses port 993 or 143.')]
    public int $imapPort = 993;

    #[ORM\Column(length: 254)]
    #[Assert\Regex(pattern: self::HOST, message: 'Enter the name of a server.')]
    public string $smtpHost = '';

    #[ORM\Column]
    #[Assert\Choice(choices: [465, 587, 2525], message: 'SMTP uses port 465 or 587.')]
    public int $smtpPort = 465;

    /** Password, sealed with the owner's account key (AccountKeys). */
    #[ORM\Column(type: Types::TEXT)]
    public string $secret = '';

    #[ORM\Column]
    public int $position = 0;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $createdAt;

    private const string HOST = '/^(?=.{1,253}$)[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?(\.[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?)*$/i';

    public function __construct(string $owner)
    {
        $this->id = bin2hex(random_bytes(8));
        $this->owner = mb_strtolower($owner);
        $this->createdAt = new \DateTimeImmutable();
    }

    public function title(): string
    {
        return '' === $this->label ? $this->address : $this->label;
    }

    /** Owner of what is kept for this space: contacts, labels, settings. */
    public function dataKey(): string
    {
        return $this->owner.'#'.$this->id;
    }
}
