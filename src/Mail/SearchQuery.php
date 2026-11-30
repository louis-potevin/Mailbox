<?php

declare(strict_types=1);

namespace App\Mail;

use App\Imap\SearchCriteria;

/**
 * Search box syntax, Gmail-style:
 *
 *   invoice from:alice "exact words" has:attachment is:unread
 *   subject:report before:2026-11-01 after:2026-10-01 larger:5M label:work
 *
 * A minus before a term leaves it out; OR between two takes either. Unknown
 * operators are searched as plain text, and told. Values only ever reach the
 * server through SearchCriteria (quoted or literal).
 */
final readonly class SearchQuery
{
    /**
     * @param list<array{string, string, bool, bool}> $terms [operator or "", value, left out, either with the one before]
     */
    private function __construct(public string $raw, private array $terms)
    {
    }

    public static function parse(?string $input): self
    {
        $input = mb_substr(trim((string) $input), 0, 500);
        preg_match_all('/(-(?=\S))?(?:([a-z_]+):)?(?:"([^"]*)"|(\S+))/iu', $input, $matches, \PREG_SET_ORDER);
        $terms = [];
        $or = false;
        foreach ($matches as $m) {
            $operator = strtolower($m[2] ?? '');
            $value = '' !== ($m[3] ?? '') ? $m[3] : ($m[4] ?? '');
            if ('' === $value) {
                continue;
            }
            if ('OR' === $m[0]) {
                $or = [] !== $terms;
                continue;
            }
            // An address of a site, an hour: not an operator.
            if (str_starts_with($value, '//')) {
                [$operator, $value] = ['', $operator.':'.$value];
            }
            $terms[] = [$operator, $value, '' !== ($m[1] ?? ''), $or];
            $or = false;
        }

        return new self($input, $terms);
    }

    public function isEmpty(): bool
    {
        return [] === $this->terms;
    }

    /**
     * @param callable(string): ?string $labelKeyword resolves a label name to its IMAP keyword
     */
    public function criteria(callable $labelKeyword): SearchCriteria
    {
        $groups = [];
        foreach ($this->terms as [$operator, $value, $negated, $or]) {
            $criteria = SearchCriteria::all();
            match ($operator) {
                'from' => $criteria->text('FROM', $value),
                'to' => $criteria->text('TO', $value),
                'cc' => $criteria->text('CC', $value),
                'subject' => $criteria->text('SUBJECT', $value),
                'has' => match (strtolower($value)) {
                    'attachment' => $criteria->header('Content-Type', 'multipart/mixed'),
                    // Newsletters and other bulk mail.
                    'unsubscribe' => $criteria->header('List-Unsubscribe', ''),
                    default => $criteria->text('TEXT', $operator.':'.$value),
                },
                'is' => match (strtolower($value)) {
                    'unread' => $criteria->flag('UNSEEN'),
                    'read' => $criteria->flag('SEEN'),
                    'unstarred' => $criteria->flag('UNFLAGGED'),
                    'starred', 'flagged' => $criteria->flag('FLAGGED'),
                    'answered', 'replied' => $criteria->flag('ANSWERED'),
                    default => $criteria->text('TEXT', $value),
                },
                'before' => self::day($value) ? $criteria->date('BEFORE', self::day($value)) : $criteria->text('TEXT', $value),
                'after' => self::day($value) ? $criteria->date('SINCE', self::day($value)) : $criteria->text('TEXT', $value),
                'older_than' => self::ago($value) ? $criteria->date('BEFORE', self::ago($value)) : $criteria->text('TEXT', $value),
                'newer_than' => self::ago($value) ? $criteria->date('SINCE', self::ago($value)) : $criteria->text('TEXT', $value),
                'smaller' => null !== self::bytes($value) ? $criteria->smaller(self::bytes($value)) : $criteria->text('TEXT', $value),
                'larger' => null !== self::bytes($value) ? $criteria->larger(self::bytes($value)) : $criteria->text('TEXT', $value),
                'label' => null !== ($keyword = $labelKeyword($value)) ? $criteria->keyword($keyword) : $criteria->text('TEXT', $value),
                default => $criteria->text('TEXT', '' === $operator ? $value : $operator.':'.$value),
            };
            if ($negated) {
                $criteria = SearchCriteria::all()->with($criteria, true);
            }
            if ($or && null !== ($before = array_pop($groups))) {
                $criteria = SearchCriteria::either($before, $criteria);
            }
            $groups[] = $criteria;
        }
        $all = SearchCriteria::all();
        foreach ($groups as $group) {
            $all->with($group);
        }

        return $all;
    }

    /**
     * @return list<string> operators and values that mean nothing here, as typed
     */
    public function unknown(): array
    {
        $unknown = [];
        foreach ($this->terms as [$operator, $value]) {
            $known = match ($operator) {
                '', 'from', 'to', 'cc', 'subject', 'label' => true,
                'has' => \in_array(strtolower($value), ['attachment', 'unsubscribe'], true),
                'is' => \in_array(strtolower($value), ['unread', 'read', 'unstarred', 'starred', 'flagged', 'answered', 'replied'], true),
                'before', 'after' => null !== self::day($value),
                'older_than', 'newer_than' => null !== self::ago($value),
                'smaller', 'larger' => null !== self::bytes($value),
                default => false,
            };
            if (!$known) {
                $unknown[] = $operator.':'.$value;
            }
        }

        return $unknown;
    }

    private static function day(string $value): ?\DateTimeImmutable
    {
        $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return false === $day ? null : $day;
    }

    /** "30d", "6m", "1y" before today. */
    private static function ago(string $value): ?\DateTimeImmutable
    {
        if (1 !== preg_match('/^(\d{1,4})([dwmy])$/i', $value, $m)) {
            return null;
        }
        $unit = ['d' => 'days', 'w' => 'weeks', 'm' => 'months', 'y' => 'years'][strtolower($m[2])];

        return new \DateTimeImmutable("today -{$m[1]} {$unit}");
    }

    private static function bytes(string $value): ?int
    {
        if (1 !== preg_match('/^(\d{1,6})([kmg]?)b?$/i', $value, $m)) {
            return null;
        }

        return (int) $m[1] * match (strtolower($m[2])) {
            'k' => 1024, 'm' => 1024 ** 2, 'g' => 1024 ** 3, default => 1,
        };
    }
}
