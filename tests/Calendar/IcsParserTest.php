<?php

declare(strict_types=1);

namespace App\Tests\Calendar;

use App\Calendar\IcsParser;
use PHPUnit\Framework\TestCase;

final class IcsParserTest extends TestCase
{
    public function testOutlookInvitationWithFoldedLinesAndWindowsZone(): void
    {
        $ics = "BEGIN:VCALENDAR\r\nMETHOD:REQUEST\r\nBEGIN:VEVENT\r\nORGANIZER;CN=\"Hugo Bernard\":mailto:hugo@agence.example\r\nDTSTART;TZID=Romance Standard Time:20261210T143000\r\nDTEND;TZID=Romance Standard Time:20261210T160000\r\nSUMMARY:Point d'étape\\, maquettes\r\n  v3\r\nLOCATION:Salle 2\r\nBEGIN:VALARM\r\nDESCRIPTION:Reminder\r\nEND:VALARM\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n";
        $event = IcsParser::parse($ics, 'UTC');

        self::assertNotNull($event);
        self::assertSame("Point d'étape, maquettes v3", $event->title);
        self::assertSame('2026-12-10T14:30:00+01:00', $event->start->format('c'));
        self::assertSame('16:00', $event->end?->format('H:i'));
        self::assertSame('hugo@agence.example', $event->organizer);
        self::assertSame('Hugo Bernard', $event->organizerName);
        self::assertTrue($event->asksAnswer());
        self::assertFalse($event->allDay);
    }

    public function testAllDayEventEndsTheDayBefore(): void
    {
        $event = IcsParser::parse("BEGIN:VCALENDAR\nBEGIN:VEVENT\nDTSTART;VALUE=DATE:20261224\nDTEND;VALUE=DATE:20261227\nSUMMARY:Holidays\nEND:VEVENT\nEND:VCALENDAR", 'Europe/Paris');

        self::assertNotNull($event);
        self::assertTrue($event->allDay);
        self::assertSame('2026-12-26', $event->lastDay()?->format('Y-m-d'));
        self::assertSame('PUBLISH', $event->method);
    }

    public function testCancellationAndUtcTimes(): void
    {
        $event = IcsParser::parse("BEGIN:VCALENDAR\nMETHOD:CANCEL\nBEGIN:VEVENT\nDTSTART:20261201T090000Z\nDURATION:PT45M\nSUMMARY:Standup\nEND:VEVENT\nEND:VCALENDAR");

        self::assertNotNull($event);
        self::assertTrue($event->isCancelled());
        self::assertSame('09:45', $event->end?->format('H:i'));
    }

    public function testNoEventNoInvitation(): void
    {
        self::assertNull(IcsParser::parse("BEGIN:VCALENDAR\nBEGIN:VTODO\nEND:VTODO\nEND:VCALENDAR"));
        self::assertNull(IcsParser::parse("BEGIN:VCALENDAR\nBEGIN:VEVENT\nSUMMARY:No date\nEND:VEVENT\nEND:VCALENDAR"));
    }

    public function testAnOrganiserThatIsNotAnAddressGetsNoAnswer(): void
    {
        $event = IcsParser::parse("BEGIN:VCALENDAR\nMETHOD:REQUEST\nBEGIN:VEVENT\nORGANIZER:mailto:a@b.example>,evil@c.example\nDTSTART:20261201T090000Z\nSUMMARY:X\nEND:VEVENT\nEND:VCALENDAR");

        self::assertNotNull($event);
        self::assertSame('', $event->organizer);
        self::assertFalse($event->asksAnswer());
    }
}
