<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\AdventGiftRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * What a door of the Advent calendar holds for the accounts of one plan.
 * The plan is the plan as it is now: earlier versions share its gifts.
 */
#[ORM\Entity(repositoryClass: AdventGiftRepository::class)]
#[ORM\UniqueConstraint(name: 'advent_gift_door', columns: ['plan_id', 'day'])]
class AdventGift
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    /** One of Advent::KINDS. */
    #[ORM\Column(length: 12)]
    public string $kind = '';

    /** How much: addresses, filters, MB, days or percent, by kind. */
    #[ORM\Column]
    public int $amount = 0;

    /** The plan tried (trial) or discounted (discount). */
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    public ?Plan $target = null;

    public function __construct(
        #[ORM\ManyToOne, ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        public Plan $plan,
        #[ORM\Column(type: 'smallint')]
        public int $day,
    ) {
    }
}
