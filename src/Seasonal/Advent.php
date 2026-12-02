<?php

declare(strict_types=1);

namespace App\Seasonal;

use App\Entity\AdventGift;
use App\Entity\Plan;

/**
 * The rules of the Advent calendar, checked on the server whatever a page
 * sends: a door opens on its day only (Paris time, so that changing the
 * clock of a device opens nothing), and no gift can cost more than it brings.
 *
 * - addresses, filters and storage are kept for good: they cost close to nothing;
 * - a trial lends the options of a better plan for a few days (not its storage);
 * - days offered are taken off the next payment, only for accounts that pay,
 *   at most DAYS_PER_YEAR a year (5 % of what the account pays);
 * - a discount only lowers a payment higher than the one made today: the
 *   first payment of a free account, or a move to a better plan.
 */
final class Advent
{
    public const string ZONE = 'Europe/Paris';
    public const int LAST = 25;
    public const int DAYS_PER_YEAR = 18;

    /** Kind => [least, most]. */
    public const array RANGES = [
        'aliases' => [1, 5],
        'filters' => [1, 50],
        'storage' => [100, 5120],
        'trial' => [1, 14],
        'days' => [1, 7],
        'discount' => [5, 50],
    ];

    public const array KINDS = ['aliases', 'filters', 'storage', 'trial', 'days', 'discount'];

    /** The door of the day, 1 to 25; null outside the calendar. */
    public static function day(\DateTimeImmutable $now): ?int
    {
        $here = $now->setTimezone(new \DateTimeZone(self::ZONE));
        $day = (int) $here->format('j');

        return '12' === $here->format('m') && $day <= self::LAST ? $day : null;
    }

    public static function year(\DateTimeImmutable $now): int
    {
        return (int) $now->setTimezone(new \DateTimeZone(self::ZONE))->format('Y');
    }

    /** When a door is: its day, in Paris. */
    public static function date(int $year, int $day): \DateTimeImmutable
    {
        return new \DateTimeImmutable(\sprintf('%d-12-%02d', $year, $day), new \DateTimeZone(self::ZONE));
    }

    /** Discounts of the calendar are used before the year ends. */
    public static function discountEnd(int $year): \DateTimeImmutable
    {
        return new \DateTimeImmutable($year.'-12-31 23:59:59', new \DateTimeZone(self::ZONE));
    }

    /** A plan better than another: it costs more. */
    public static function better(Plan $plan, ?Plan $than): bool
    {
        return $plan->monthly > ($than->monthly ?? 0);
    }

    /**
     * What the administration sends for a plan's calendar.
     *
     * @param array<int, array{kind?: mixed, amount?: mixed, target?: mixed}> $rows  by day
     * @param list<Plan>                                                      $plans the plans sold now
     *
     * @return array{gifts: array<int, AdventGift>, errors: array<int, string>}
     */
    public static function check(Plan $plan, array $rows, array $plans): array
    {
        [$gifts, $errors, $days] = [[], [], 0];
        for ($day = 1; $day <= self::LAST; ++$day) {
            $row = $rows[$day] ?? [];
            $kind = \is_string($row['kind'] ?? null) ? $row['kind'] : '';
            if ('' === $kind) {
                continue;
            }
            $amount = is_numeric($row['amount'] ?? null) ? (int) $row['amount'] : 0;
            $targetId = is_numeric($row['target'] ?? null) ? (int) $row['target'] : 0;
            $target = array_find($plans, static fn (Plan $p): bool => $p->id === $targetId);
            $error = match (true) {
                !\in_array($kind, self::KINDS, true) => 'Unknown gift.',
                $amount < self::RANGES[$kind][0] || $amount > self::RANGES[$kind][1] => 'Out of the allowed range.',
                \in_array($kind, ['trial', 'discount'], true) && (null === $target || !self::better($target, $plan)) => 'Choose a better plan than this one.',
                'days' === $kind && $plan->isFree() => 'Days are offered only to plans that are paid for.',
                default => null,
            };
            if (null !== $error) {
                $errors[$day] = $error;
                continue;
            }
            if ('days' === $kind) {
                $days += $amount;
            }
            $gift = new AdventGift($plan, $day);
            [$gift->kind, $gift->amount, $gift->target] = [$kind, $amount, \in_array($kind, ['trial', 'discount'], true) ? $target : null];
            $gifts[$day] = $gift;
        }
        if ($days > self::DAYS_PER_YEAR) {
            $errors[0] = 'At most 18 days offered in all.';
        }

        return ['gifts' => $gifts, 'errors' => $errors];
    }

    /**
     * What a plan's calendar can cost for one account at most: the days
     * offered, at the price of its own period. The rest costs close to nothing
     * or comes with a higher payment.
     *
     * @param array<int, AdventGift> $gifts
     *
     * @return array{days: int, month: int, year: int, share: float}
     */
    public static function cost(Plan $plan, array $gifts): array
    {
        $days = array_sum(array_map(static fn (AdventGift $g): int => 'days' === $g->kind ? $g->amount : 0, $gifts));

        return [
            'days' => $days,
            'month' => intdiv($plan->monthly * 12 * $days, 365),
            'year' => intdiv($plan->yearly * $days, 365),
            'share' => round($days / 365 * 100, 1),
        ];
    }

    /**
     * A calendar to start from, more generous for the plans that cost more.
     * The cheapest plan tries and discounts the next one; the best one,
     * having nothing better, gets more of what it keeps.
     *
     * @return array<int, AdventGift>
     */
    public static function suggest(Plan $plan, ?Plan $next): array
    {
        $doors = match (true) {
            $plan->isFree() => [
                ['filters', 5], ['storage', 256], ['trial', 3], ['aliases', 1], ['filters', 5], ['storage', 256], ['discount', 15], ['trial', 3],
                ['filters', 5], ['storage', 256], ['trial', 3], ['filters', 5], ['storage', 256], ['discount', 20], ['trial', 3], ['filters', 5],
                ['storage', 512], ['aliases', 1], ['trial', 3], ['filters', 10], ['discount', 25], ['storage', 512], ['trial', 5], ['filters', 10],
                ['storage', 1024],
            ],
            null !== $next => [
                ['filters', 10], ['storage', 512], ['trial', 7], ['aliases', 1], ['filters', 10], ['days', 2], ['discount', 20], ['storage', 512],
                ['aliases', 1], ['filters', 10], ['trial', 7], ['days', 2], ['storage', 512], ['aliases', 1], ['discount', 25], ['filters', 10],
                ['storage', 512], ['days', 2], ['trial', 7], ['aliases', 1], ['filters', 20], ['storage', 1024], ['discount', 30], ['aliases', 1],
                ['days', 5],
            ],
            default => [
                ['filters', 20], ['storage', 1024], ['aliases', 2], ['days', 3], ['filters', 20], ['storage', 1024], ['aliases', 2], ['filters', 20],
                ['storage', 1024], ['days', 3], ['aliases', 2], ['filters', 20], ['storage', 1024], ['aliases', 2], ['filters', 20], ['days', 3],
                ['storage', 1024], ['aliases', 2], ['filters', 20], ['storage', 1024], ['aliases', 2], ['filters', 20], ['storage', 2048], ['aliases', 2],
                ['days', 7],
            ],
        };
        $gifts = [];
        foreach ($doors as $i => [$kind, $amount]) {
            if (\in_array($kind, ['trial', 'discount'], true) && null === $next) {
                [$kind, $amount] = ['storage', 512];
            }
            $gift = new AdventGift($plan, $i + 1);
            [$gift->kind, $gift->amount, $gift->target] = [$kind, $amount, \in_array($kind, ['trial', 'discount'], true) ? $next : null];
            $gifts[$i + 1] = $gift;
        }

        return $gifts;
    }
}
