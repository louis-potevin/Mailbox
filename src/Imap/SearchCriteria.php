<?php

declare(strict_types=1);

namespace App\Imap;

/**
 * IMAP search criteria built from trusted keywords and untrusted values.
 * Values are never written into the command text: they become placeholders
 * that ImapClient quotes or sends as literals.
 */
final class SearchCriteria
{
    /** @var list<string> */
    private array $parts = [];
    /** @var list<string> */
    private array $values = [];

    public static function all(): self
    {
        return new self();
    }

    /** FROM, TO, CC, SUBJECT, BODY, TEXT followed by a value. */
    public function text(string $key, string $value): self
    {
        if (!\in_array($key, ['FROM', 'TO', 'CC', 'BCC', 'SUBJECT', 'BODY', 'TEXT'], true)) {
            throw new \InvalidArgumentException('Unknown search key '.$key);
        }
        $value = trim(str_replace(["\r", "\n", "\0"], ' ', $value));
        if ('' !== $value) {
            $this->parts[] = $key.' ?';
            $this->values[] = $value;
        }

        return $this;
    }

    public function header(string $name, string $value): self
    {
        if (1 !== preg_match('/^[A-Za-z0-9-]{1,64}$/', $name)) {
            throw new \InvalidArgumentException('Invalid header name.');
        }
        $this->parts[] = 'HEADER '.$name.' ?';
        $this->values[] = trim(str_replace(["\r", "\n", "\0"], ' ', $value));

        return $this;
    }

    /** SEEN, UNSEEN, FLAGGED, UNFLAGGED, ANSWERED, DRAFT. */
    public function flag(string $key): self
    {
        if (!\in_array($key, ['SEEN', 'UNSEEN', 'FLAGGED', 'UNFLAGGED', 'ANSWERED', 'UNANSWERED', 'DRAFT'], true)) {
            throw new \InvalidArgumentException('Unknown flag criterion '.$key);
        }
        $this->parts[] = $key;

        return $this;
    }

    public function keyword(string $keyword): self
    {
        if (1 !== preg_match('/^\$?[A-Za-z0-9_.\-]{1,64}$/', $keyword)) {
            throw new \InvalidArgumentException('Invalid keyword.');
        }
        $this->parts[] = 'KEYWORD '.$keyword;

        return $this;
    }

    /** SINCE or BEFORE a day (dates are atoms, validated here). */
    public function date(string $key, \DateTimeInterface $day): self
    {
        if (!\in_array($key, ['SINCE', 'BEFORE', 'ON'], true)) {
            throw new \InvalidArgumentException('Unknown date criterion '.$key);
        }
        $this->parts[] = $key.' '.$day->format('j-M-Y');

        return $this;
    }

    public function larger(int $bytes): self
    {
        $this->parts[] = 'LARGER '.max(0, $bytes);

        return $this;
    }

    public function smaller(int $bytes): self
    {
        $this->parts[] = 'SMALLER '.max(0, $bytes);

        return $this;
    }

    /** This and the other one; or this, but not the other one. */
    public function with(self $other, bool $negated = false): self
    {
        if (!$other->isEmpty()) {
            $this->parts[] = $negated ? 'NOT ('.implode(' ', $other->parts).')' : implode(' ', $other->parts);
            array_push($this->values, ...$other->values);
        }

        return $this;
    }

    public static function either(self $a, self $b): self
    {
        if ($a->isEmpty() || $b->isEmpty()) {
            return new self();
        }
        $either = new self();
        $either->parts[] = 'OR ('.implode(' ', $a->parts).') ('.implode(' ', $b->parts).')';
        $either->values = [...$a->values, ...$b->values];

        return $either;
    }

    public function isEmpty(): bool
    {
        return [] === $this->parts;
    }

    /**
     * @return array{0: string, 1: list<string>} command text with "?" placeholders, and the values
     */
    public function compile(): array
    {
        return [[] === $this->parts ? 'ALL' : implode(' ', $this->parts), $this->values];
    }
}
