<?php

declare(strict_types=1);

namespace App\Seasonal;

/**
 * The special events the site can dress up for, and their usual days:
 * those that move (Easter, Black Friday) are worked out for the year.
 */
final class Seasons
{
    public const array THEMES = ['christmas', 'newyear', 'valentine', 'easter', 'summer', 'halloween', 'blackfriday'];

    /** The usual words of a theme, translated for each reader. */
    public const array TITLES = [
        'christmas' => 'Happy holidays',
        'newyear' => 'Happy New Year',
        'valentine' => 'Happy Valentine’s Day',
        'easter' => 'Happy Easter',
        'summer' => 'Have a good summer',
        'halloween' => 'Happy Halloween',
        'blackfriday' => 'Black Friday',
    ];

    public const array NAMES = [
        'christmas' => 'Christmas',
        'newyear' => 'New Year',
        'valentine' => 'Valentine’s Day',
        'easter' => 'Easter',
        'summer' => 'Summer',
        'halloween' => 'Halloween',
        'blackfriday' => 'Black Friday',
    ];

    /**
     * The next days of a theme that are not over yet.
     *
     * @return array{\DateTimeImmutable, \DateTimeImmutable} first and last day
     */
    public static function days(string $theme, \DateTimeImmutable $today): array
    {
        $today = new \DateTimeImmutable($today->format('Y-m-d'));
        $year = (int) $today->format('Y');
        foreach ([$year - 1, $year, $year + 1] as $y) {
            [$from, $to] = self::inYear($theme, $y);
            if ($to >= $today) {
                return [$from, $to];
            }
        }

        return self::inYear($theme, $year + 1);
    }

    /** @return array{\DateTimeImmutable, \DateTimeImmutable} */
    public static function inYear(string $theme, int $year): array
    {
        $day = static fn (string $date): \DateTimeImmutable => new \DateTimeImmutable($date);

        return match ($theme) {
            'newyear' => [$day("$year-12-27"), $day(($year + 1).'-01-03')],
            'valentine' => [$day("$year-02-07"), $day("$year-02-14")],
            'easter' => [self::easter($year)->modify('-7 days'), self::easter($year)->modify('+1 day')],
            'summer' => [$day("$year-06-21"), $day("$year-08-31")],
            'halloween' => [$day("$year-10-20"), $day("$year-10-31")],
            // From the Monday before to Cyber Monday.
            'blackfriday' => [self::blackFriday($year)->modify('-4 days'), self::blackFriday($year)->modify('+3 days')],
            default => [$day("$year-12-01"), $day("$year-12-26")],
        };
    }

    /** Easter Sunday (Gregorian, "anonymous" algorithm): no calendar extension needed. */
    public static function easter(int $year): \DateTimeImmutable
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $h = (19 * $a + $b - intdiv($b, 4) - intdiv($b - intdiv($b + 8, 25) + 1, 3) + 15) % 30;
        $l = (32 + 2 * ($b % 4) + 2 * intdiv($c, 4) - $h - $c % 4) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $dayOfMonth = ($h + $l - 7 * $m + 114) % 31 + 1;

        return new \DateTimeImmutable(\sprintf('%04d-%02d-%02d', $year, $month, $dayOfMonth));
    }

    /** The day after the fourth Thursday of November. */
    public static function blackFriday(int $year): \DateTimeImmutable
    {
        return new \DateTimeImmutable("fourth thursday of november $year")->modify('+1 day');
    }
}
