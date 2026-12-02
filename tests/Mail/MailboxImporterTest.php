<?php

declare(strict_types=1);

namespace App\Tests\Mail;

use App\Mail\MailboxImporter;
use PHPUnit\Framework\TestCase;

final class MailboxImporterTest extends TestCase
{
    public function testMboxIsSplitAndQuotedFromLinesAreRestored(): void
    {
        $mbox = "From alice@example.org Mon Dec  1 10:00:00 2026\nFrom: Alice <alice@example.org>\nSubject: One\n\nHello\n>From the start, it worked.\n\nFrom bob@example.org Mon Dec  1 11:00:00 2026\nFrom: Bob <bob@example.org>\nSubject: Two\n\nBye\n";
        $file = tempnam(sys_get_temp_dir(), 'mbox');
        file_put_contents($file, $mbox);
        $messages = iterator_to_array(MailboxImporter::messages('Takeout.mbox', $file), false);
        unlink($file);

        self::assertCount(2, $messages);
        self::assertStringContainsString("Subject: One\n\nHello\nFrom the start, it worked.\n", $messages[0]);
        self::assertStringStartsWith('From: Bob', $messages[1]);
    }

    public function testAVeryLongLineIsReadInPiecesAndNotSplit(): void
    {
        // "From " lands at the start of a piece, not of a line: no new message.
        $long = str_repeat('a', (1 << 20) - 1).'From x@example.org Mon Dec  1 10:00:00 2026'.str_repeat('b', 2 << 20);
        $mbox = "From alice@example.org Mon Dec  1 10:00:00 2026\nFrom: Alice <alice@example.org>\nSubject: Long\n\n".$long."\n\nFrom bob@example.org Mon Dec  1 11:00:00 2026\nFrom: Bob <bob@example.org>\nSubject: Two\n\nBye\n";
        $handle = fopen('php://memory', 'r+');
        fwrite($handle, $mbox);
        rewind($handle);
        $messages = iterator_to_array(MailboxImporter::fromMbox($handle), false);

        self::assertCount(2, $messages);
        self::assertStringContainsString($long, $messages[0]);
        self::assertStringStartsWith('From: Bob', $messages[1]);
    }

    public function testZipOfOurExport(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'zip');
        $zip = new \ZipArchive();
        $zip->open($file, \ZipArchive::OVERWRITE);
        $zip->addFromString('contacts.vcf', 'BEGIN:VCARD');
        $zip->addFromString('mail/INBOX/1.eml', "From: a@b.example\nSubject: x\n\nHi\n");
        $zip->addFromString('mail/Archive/7.eml', "Date: Mon, 1 Dec 2026 10:00:00 +0100\nSubject: y\n\nHo\n");
        $zip->close();
        $messages = iterator_to_array(MailboxImporter::messages('mailbox.zip', $file), false);
        unlink($file);

        self::assertCount(2, $messages);
    }

    public function testOnlyMailLooksLikeMail(): void
    {
        self::assertTrue(MailboxImporter::looksLikeMail("From: a@b.example\nSubject: x\n\nHi"));
        self::assertFalse(MailboxImporter::looksLikeMail("Dear diary,\nToday...\n"));
        self::assertFalse(MailboxImporter::looksLikeMail('<html><body>Subject: x</body></html>'));
    }
}
