<?php

declare(strict_types=1);

namespace App\Tests\Mail;

use App\Mail\TheirTime;
use PHPUnit\Framework\TestCase;

final class TheirTimeTest extends TestCase
{
    public function testTheSendersHourWhenItDiffersFromOurs(): void
    {
        $now = new \DateTimeImmutable('2026-12-02 11:00:00', new \DateTimeZone('Europe/Paris'));
        $tokyo = new \DateTimeImmutable('2026-12-02 18:30:00 +0900');

        self::assertSame('19:00 +09:00', TheirTime::now($tokyo, $now, 'Europe/Paris')?->format('H:i P'));
        self::assertNull(TheirTime::now(new \DateTimeImmutable('2026-12-02 10:00:00 +0100'), $now, 'Europe/Paris'), 'same offset');
        self::assertNull(TheirTime::now(new \DateTimeImmutable('2026-12-02 10:00:00 +0000'), $now, 'Europe/Paris'), 'UTC says nothing');
        self::assertNull(TheirTime::now(new \DateTimeImmutable('2026-10-01 10:00:00 +0900'), $now, 'Europe/Paris'), 'too old');
        self::assertNull(TheirTime::now(null, $now, 'Europe/Paris'));
    }
}
