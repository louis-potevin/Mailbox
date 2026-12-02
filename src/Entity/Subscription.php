<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\SubscriptionRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/** The plan of an account: paid through Stripe, or given by an administrator. */
#[ORM\Entity(repositoryClass: SubscriptionRepository::class)]
class Subscription
{
    #[ORM\Id, ORM\Column(length: 254)]
    public string $owner;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    public ?Plan $plan = null;

    /** Stripe's status, or "given". */
    #[ORM\Column(length: 24)]
    public string $status = '';

    #[ORM\Column(length: 100, nullable: true, unique: true)]
    public ?string $customerId = null;

    #[ORM\Column(length: 100, nullable: true, unique: true)]
    public ?string $subscriptionId = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $startedAt = null;

    /** End of what is paid. */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $periodEnd = null;

    /** Cancelled: not renewed at the end of the period. */
    #[ORM\Column]
    public bool $ending = false;

    #[ORM\Column(name: 'billing_interval', length: 8)]
    public string $interval = 'month';

    /** A discount taken when subscribing, kept with the plan (as Stripe says). */
    #[ORM\Column(options: ['default' => 0])]
    public int $discountPercent = 0;

    #[ORM\Column(length: 60, options: ['default' => ''])]
    public string $discountLabel = '';

    public function __construct(string $owner)
    {
        $this->owner = mb_strtolower($owner);
    }

    public function isInForce(): bool
    {
        return match ($this->status) {
            'given' => null === $this->periodEnd || $this->periodEnd > new \DateTimeImmutable(),
            'active', 'trialing' => true,
            // A refused card is tried again for a while.
            'past_due' => null !== $this->periodEnd && $this->periodEnd > new \DateTimeImmutable('-7 days'),
            default => false,
        };
    }

    /** What this account pays for a plan at its interval, its discount included. */
    public function priceOf(Plan $plan): int
    {
        return Plan::discounted($plan->price($this->interval), $this->isPaid() ? $this->discountPercent : 0);
    }

    public function isPaid(): bool
    {
        return null !== $this->subscriptionId && 'given' !== $this->status;
    }

    /** The time during which a consumer can withdraw. */
    public function canWithdraw(): bool
    {
        return $this->isPaid() && $this->isInForce() && null !== $this->startedAt && $this->startedAt > new \DateTimeImmutable('-14 days');
    }
}
