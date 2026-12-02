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

    /**
     * Groups the contact belongs to ("Family", "Team"): typing one in an
     * address field offers everyone in it.
     *
     * @var list<string>
     */
    #[ORM\Column(name: 'contact_groups', type: Types::JSON, options: ['default' => '[]'])]
    public array $groups = [];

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

    public const int GROUPS = 10;

    /**
     * Group names from what was typed: comma separated, trimmed, without
     * duplicates whatever the case, 40 characters each, ten at most.
     *
     * @return list<string>
     */
    public static function groupsFrom(string $text): array
    {
        $groups = [];
        foreach (explode(',', $text) as $group) {
            $group = mb_substr(trim((string) preg_replace('/[\x00-\x1f\x7f]+|\s+/u', ' ', $group)), 0, 40);
            if ('' !== $group && !\in_array(mb_strtolower($group), array_map(mb_strtolower(...), $groups), true)) {
                $groups[] = $group;
            }
        }

        return \array_slice($groups, 0, self::GROUPS);
    }

    public function label(): string
    {
        return '' === $this->name ? $this->address : $this->name;
    }
}
