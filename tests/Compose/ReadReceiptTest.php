<?php

declare(strict_types=1);

namespace App\Tests\Compose;

use App\Compose\ReadReceipt;
use PHPUnit\Framework\TestCase;

final class ReadReceiptTest extends TestCase
{
    public function testOnlyTheSenderMayAskForAReceipt(): void
    {
        self::assertSame('alice@example.org', ReadReceipt::asked('Alice <Alice@Example.org>', ['alice@example.org']));
        // Anyone else would learn from the receipt that the message was read.
        self::assertNull(ReadReceipt::asked('tracker@spy.example', ['alice@example.org']));
        self::assertNull(ReadReceipt::asked('', ['alice@example.org']));
    }

    public function testTheReceiptIsAReportMailProgramsUnderstand(): void
    {
        $raw = ReadReceipt::build('alice@example.org', 'bob@example.org', 'Read: Hello', 'abc@example.org', 'Your message was opened.', new \DateTimeImmutable('2026-12-02 12:00'))
            ->from('bob@example.org')->toString();

        self::assertMatchesRegularExpression('/Content-Type: multipart\/report;.*\s*report-type=disposition-notification/', $raw);
        self::assertStringContainsString('Content-Type: message/disposition-notification', $raw);
        self::assertStringContainsString('Original-Message-ID: <abc@example.org>', $raw);
        self::assertStringContainsString('Disposition: manual-action/MDN-sent-manually; displayed', $raw);
    }

    public function testAReceiptGoesOnlyToAProvedSenderOrAColleague(): void
    {
        self::assertTrue(ReadReceipt::trusted('pass', 'boss@example.org', 'me@mail.test'));
        self::assertTrue(ReadReceipt::trusted(null, 'alice@MAIL.test', 'bob@mail.test'));
        self::assertFalse(ReadReceipt::trusted(null, 'someone@example.org', 'bob@mail.test'));
        self::assertFalse(ReadReceipt::trusted('fail', 'someone@example.org', 'bob@mail.test'));
    }
}
