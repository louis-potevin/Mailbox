<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\AdventClaimRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * A door an account opened, on its day only. The gift is copied here as it
 * was: changing the calendar afterwards changes nothing that was received.
 */
#[ORM\Entity(repositoryClass: AdventClaimRepository::class)]
#[ORM\UniqueConstraint(name: 'advent_claim_door', columns: ['owner', 'year', 'day'])]
#[ORM\Index(name: 'advent_claim_owner', columns: ['owner', 'kind'])]
class AdventClaim
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 12)]
    public string $kind = '';

    #[ORM\Column]
    public int $amount = 0;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    public ?Plan $target = null;

    /** End of a trial, or last moment a discount can be used. */
    #[ORM\Column(nullable: true)]
    public ?\DateTimeImmutable $until = null;

    /** A discount taken with a payment. */
    #[ORM\Column(options: ['default' => false])]
    public bool $used = false;

    /** Days offered: what was taken off the next payment, in cents. */
    #[ORM\Column(options: ['default' => 0])]
    public int $credit = 0;

    /** Days offered to a plan given until a date: its new end. */
    #[ORM\Column(nullable: true)]
    public ?\DateTimeImmutable $extended = null;

    #[ORM\Column]
    public \DateTimeImmutable $openedAt;

    public function __construct(
        #[ORM\Column(length: 254)]
        public string $owner,
        #[ORM\Column(type: 'smallint')]
        public int $year,
        #[ORM\Column(type: 'smallint')]
        public int $day,
    ) {
        $this->openedAt = new \DateTimeImmutable();
    }
}
