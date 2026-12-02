<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\PlanRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/** What an account gets, and for how much. Edited in the administration. */
#[ORM\Entity(repositoryClass: PlanRepository::class)]
class Plan
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 30)]
    #[Assert\NotBlank, Assert\Length(max: 30)]
    public string $name = '';

    #[ORM\Column(length: 120)]
    #[Assert\Length(max: 120)]
    public string $tagline = '';

    /** Prices in cents, tax included; both 0 for the free plan. */
    #[ORM\Column]
    #[Assert\Range(min: 0, max: 1000000)]
    public int $monthly = 0;

    #[ORM\Column]
    #[Assert\Range(min: 0, max: 10000000)]
    public int $yearly = 0;

    #[ORM\Column]
    #[Assert\Range(min: 0, max: 10485760)]
    public int $quotaMb = 1024;

    /** Other mailboxes opened as spaces. */
    #[ORM\Column]
    #[Assert\Range(min: 0, max: 100)]
    public int $spaces = 0;

    /** Other mailboxes whose messages keep arriving here. */
    #[ORM\Column(options: ['default' => 1])]
    #[Assert\Range(min: 0, max: 100)]
    public int $transfers = 1;

    /** Requests of programs. */
    #[ORM\Column(options: ['default' => 500])]
    #[Assert\Range(min: 0, max: 10000000)]
    public int $apiPerHour = 500;

    #[ORM\Column(options: ['default' => 5000])]
    #[Assert\Range(min: 0, max: 100000000)]
    public int $apiPerDay = 5000;

    #[ORM\Column(options: ['default' => 50000])]
    #[Assert\Range(min: 0, max: 1000000000)]
    public int $apiPerMonth = 50000;

    /** Minutes between two looks at the mailboxes received continuously. */
    #[ORM\Column(options: ['default' => 5])]
    #[Assert\Range(min: 1, max: 1440)]
    public int $receiveMinutes = 5;

    /** Other addresses of the account, on this service. */
    #[ORM\Column(options: ['default' => 0])]
    #[Assert\Range(min: 0, max: 500)]
    public int $aliases = 0;

    #[ORM\Column(options: ['default' => 50])]
    #[Assert\Range(min: 0, max: 1000)]
    public int $filters = 50;

    /** Experimental tools. */
    #[ORM\Column(options: ['default' => false])]
    public bool $beta = false;

    /** Messages sent per hour. */
    #[ORM\Column(options: ['default' => 100])]
    #[Assert\Range(min: 1, max: 10000)]
    public int $sendPerHour = 100;

    #[ORM\Column]
    public bool $api = true;

    #[ORM\Column]
    public bool $highlighted = false;

    #[ORM\Column]
    public bool $active = true;

    #[ORM\Column]
    public int $position = 0;

    /** Prices created in Stripe ("price_…"). */
    #[ORM\Column(length: 100)]
    #[Assert\Regex('/^(price_[A-Za-z0-9]+)?$/')]
    public string $stripeMonthly = '';

    #[ORM\Column(length: 100)]
    #[Assert\Regex('/^(price_[A-Za-z0-9]+)?$/')]
    public string $stripeYearly = '';

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $createdAt;

    /**
     * Set on an earlier version kept for the accounts that had it when the
     * plan was changed: the plan as it is now. Such a version is never sold.
     */
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    public ?Plan $successor = null;

    #[ORM\Column(options: ['default' => 1])]
    public int $version = 1;

    /**
     * An occasional discount (a holiday, an event): those who subscribe while
     * it runs keep it for as long as they keep this plan, new versions
     * included. Not one of the terms: changing it makes no new version.
     */
    #[ORM\Column(options: ['default' => 0])]
    #[Assert\Range(min: 0, max: 90)]
    public int $promoPercent = 0;

    #[ORM\Column(length: 60, options: ['default' => ''])]
    #[Assert\Length(max: 60)]
    public string $promoLabel = '';

    /** First and last day of the discount (inclusive); null: no limit. */
    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $promoStarts = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $promoEnds = null;

    /** The Stripe coupon made for this discount, and the percent it was made for. */
    #[ORM\Column(length: 100, options: ['default' => ''])]
    public string $stripeCoupon = '';

    #[ORM\Column(options: ['default' => 0])]
    public int $stripeCouponPercent = 0;

    /** What an account pays for and gets: changing one of these makes a new version. */
    public const array TERMS = ['monthly', 'yearly', 'quotaMb', 'spaces', 'transfers', 'apiPerHour', 'apiPerDay', 'apiPerMonth', 'receiveMinutes', 'aliases', 'filters', 'beta', 'sendPerHour', 'api', 'stripeMonthly', 'stripeYearly'];

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function isEarlierVersion(): bool
    {
        return null !== $this->successor;
    }

    /** A copy of the terms as they are, kept for those who have them. */
    public function keepAsEarlierVersion(): self
    {
        $copy = new self();
        foreach ([...self::TERMS, 'name', 'tagline', 'position', 'version'] as $field) {
            $copy->{$field} = $this->{$field};
        }
        $copy->active = false;
        $copy->highlighted = false;
        $copy->successor = $this;
        $copy->createdAt = $this->createdAt;

        return $copy;
    }

    /** Price for an interval ("month" or "year"), in cents. */
    public function price(string $interval): int
    {
        return 'year' === $interval ? $this->yearly : $this->monthly;
    }

    public function stripePrice(string $interval): string
    {
        return 'year' === $interval ? $this->stripeYearly : $this->stripeMonthly;
    }

    public function isFree(): bool
    {
        return 0 === $this->monthly && 0 === $this->yearly;
    }

    /** The discount given to those who subscribe now, in percent; 0 when none runs. */
    public function promo(?\DateTimeImmutable $now = null): int
    {
        $today = ($now ?? new \DateTimeImmutable())->format('Y-m-d');
        if ($this->promoPercent <= 0 || !$this->active || null !== $this->successor || $this->isFree()) {
            return 0;
        }
        if (null !== $this->promoStarts && $today < $this->promoStarts->format('Y-m-d')) {
            return 0;
        }
        if (null !== $this->promoEnds && $today > $this->promoEnds->format('Y-m-d')) {
            return 0;
        }

        return $this->promoPercent;
    }

    /** What a price becomes with a discount, in cents (rounded as Stripe does). */
    public static function discounted(int $cents, int $percent): int
    {
        return $percent <= 0 ? $cents : (int) round($cents * (100 - min(100, $percent)) / 100);
    }

    /** The plan as it is now, for any of its versions: a discount stays within it. */
    public function family(): self
    {
        return $this->successor ?? $this;
    }

    /** Percent saved by paying for a year. */
    public function saving(): int
    {
        return $this->monthly > 0 && $this->yearly > 0 ? max(0, (int) round(100 - 100 * $this->yearly / ($this->monthly * 12))) : 0;
    }
}
