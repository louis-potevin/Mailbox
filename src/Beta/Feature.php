<?php

declare(strict_types=1);

namespace App\Beta;

/** Tools still being tried out. */
enum Feature: string
{
    case Schedule = 'schedule';
    case Snooze = 'snooze';
    case Links = 'links';
    case Trackers = 'trackers';

    public function label(): string
    {
        return match ($this) {
            self::Schedule => 'Send later',
            self::Snooze => 'Snooze messages',
            self::Links => 'Misleading links',
            self::Trackers => 'Hidden trackers',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Schedule => 'Write now, and choose the day and time your message leaves.',
            self::Snooze => 'Put a message aside: it comes back to Inbox, unread, when you chose, while the mailbox is open here.',
            self::Links => 'A warning above messages whose links lead elsewhere than what they show.',
            self::Trackers => 'Point out the invisible pixels some senders slip in to learn when you open their message.',
        };
    }
}
