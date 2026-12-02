<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\FollowUpRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A sent message that should come back if nobody answers. Only its
 * identifier is kept, nothing of what it says.
 */
#[ORM\Entity(repositoryClass: FollowUpRepository::class)]
#[ORM\Index(columns: ['owner', 'due'])]
class FollowUp
{
    /** Days to wait, offered in the compose window. */
    public const array DAYS = [1, 3, 7];

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 290)]
    public string $owner;

    #[ORM\Column(length: 255)]
    public string $messageId;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $due;

    public function __construct(string $owner, string $messageId, \DateTimeImmutable $due)
    {
        $this->owner = $owner;
        $this->messageId = $messageId;
        $this->due = $due;
    }
}
