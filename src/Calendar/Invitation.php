<?php

declare(strict_types=1);

namespace App\Calendar;

/**
 * An event sent by mail (an iCalendar part): what the reader needs to decide,
 * and nothing else. Times are absolute; all-day events have no time.
 */
final readonly class Invitation
{
    public function __construct(
        public string $title,
        public \DateTimeImmutable $start,
        public ?\DateTimeImmutable $end,
        public bool $allDay,
        public string $location = '',
        public string $organizer = '',
        public string $organizerName = '',
        /** REQUEST (an invitation), CANCEL (called off), PUBLISH (for information)… */
        public string $method = 'PUBLISH',
        public string $uid = '',
        public int $sequence = 0,
        /** index of the attachment that carries it, to download it */
        public ?int $attachment = null,
    ) {
    }

    public function isCancelled(): bool
    {
        return 'CANCEL' === $this->method;
    }

    public function asksAnswer(): bool
    {
        return 'REQUEST' === $this->method && '' !== $this->organizer;
    }

    /** Last day shown for an all-day event (the end date is exclusive in iCalendar). */
    public function lastDay(): ?\DateTimeImmutable
    {
        if (!$this->allDay || null === $this->end) {
            return null;
        }
        $last = $this->end->modify('-1 day');

        return $last > $this->start ? $last : null;
    }
}
