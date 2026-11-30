<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\SnoozeRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/** A message put aside, and when it comes back. Nothing of what it says. */
#[ORM\Entity(repositoryClass: SnoozeRepository::class)]
#[ORM\Index(columns: ['owner', 'until'])]
class Snooze
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 290)]
    public string $owner;

    #[ORM\Column]
    public int $uid;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $until;

    public function __construct(string $owner, int $uid, \DateTimeImmutable $until)
    {
        $this->owner = $owner;
        $this->uid = $uid;
        $this->until = $until;
    }
}
