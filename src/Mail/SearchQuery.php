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
 * Unknown operators are searched as plain text. Values only ever reach the
 * server through SearchCriteria (quoted or literal).
 */
final readonly class SearchQuery
{
    /**
     * @param list<array{0: string, 1: string}> $terms [operator or "", value]
     */
    private function __construct(public string $raw, private array $terms)
    {
    }

    public static function parse(?string $input): self
    {
        $input = mb_substr(trim((string) $input), 0, 500);
        preg_match_all('/(?:([a-z_]+):)?(?:"([^"]*)"|(\S+))/iu', $input, $matches, \PREG_SET_ORDER);
        $terms = [];
        foreach ($matches as $m) {
            $operator = strtolower($m[1] ?? '');
            $value = '' !== ($m[2] ?? '') ? $m[2] : ($m[3] ?? '');
            if ('' === $value) {
                continue;
            }
            $terms[] = [$operator, $value];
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
        $criteria = SearchCriteria::all();
        foreach ($this->terms as [$operator, $value]) {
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
        }

        return $criteria;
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
