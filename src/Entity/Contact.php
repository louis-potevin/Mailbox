<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ContactRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Someone the user writes to. Collected automatically when sending, and
 * editable in the contacts page; used for address autocompletion.
 */
#[ORM\Entity(repositoryClass: ContactRepository::class)]
#[ORM\UniqueConstraint(columns: ['owner', 'address'])]
class Contact
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 254)]
    public string $owner;

    #[ORM\Column(length: 254)]
    #[Assert\NotBlank, Assert\Email(message: 'This is not a valid address.')]
    public string $address = '';

    #[ORM\Column(length: 120)]
    #[Assert\Length(max: 120)]
    public string $name = '';

    #[ORM\Column(length: 120)]
    #[Assert\Length(max: 120)]
    public string $organization = '';

    #[ORM\Column(length: 40)]
    #[Assert\Length(max: 40)]
    public string $phone = '';

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\Length(max: 2000)]
    public string $notes = '';

    #[ORM\Column]
    public bool $favorite = false;

    #[ORM\Column]
    public int $timesContacted = 0;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $lastContacted = null;

    public function __construct(string $owner, string $address = '', string $name = '')
    {
        $this->owner = mb_strtolower($owner);
        $this->address = mb_strtolower(trim($address));
        $this->name = trim($name);
    }

    public function label(): string
    {
        return '' === $this->name ? $this->address : $this->name;
    }
}
