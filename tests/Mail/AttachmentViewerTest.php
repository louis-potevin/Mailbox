<?php

declare(strict_types=1);

namespace App\Tests\Mail;

use App\Mail\Attachment;
use App\Mail\MailboxReader;
use PHPUnit\Framework\TestCase;
use ZBateson\MailMimeParser\Message;

final class AttachmentViewerTest extends TestCase
{
    public function testEachFileOpensTheWayItCan(): void
    {
        self::assertSame('image', new Attachment(0, 'a.png', 'image/png', 10)->viewer());
        self::assertSame('pdf', new Attachment(0, 'a.pdf', 'application/pdf', 10)->viewer());
        self::assertSame('text', new Attachment(0, 'a.txt', 'text/plain', 10)->viewer());
        self::assertSame('message', new Attachment(0, 'a.eml', 'message/rfc822', 10)->viewer());
        self::assertNull(new Attachment(0, 'a.html', 'text/html', 10)->viewer());
        self::assertNull(new Attachment(0, 'a.svg', 'image/svg+xml', 10)->viewer());
        self::assertNull(new Attachment(0, 'big.txt', 'text/plain', 5_000_000)->viewer());
        self::assertNull(new Attachment(0, 'a.pdf', 'application/pdf', 10, virus: 'Eicar-Test-Signature')->viewer());
    }

    public function testAFileSentWithAGenericTypeIsRecognisedFromItsBytes(): void
    {
        self::assertSame('application/pdf', Attachment::typeOf('application/octet-stream', "%PDF-1.7\n..."));
        self::assertSame('application/pdf', Attachment::typeOf('Application/X-PDF', 'anything'));
        self::assertSame('image/png', Attachment::typeOf('', "\x89PNG\r\n\x1a\n...."));
        self::assertSame('image/jpeg', Attachment::typeOf('image/pjpeg', '....'));
        self::assertSame('image/webp', Attachment::typeOf('application/octet-stream', 'RIFF....WEBPVP8 '));
        // Never HTML, SVG or script from guessing, whatever the bytes say.
        self::assertSame('application/octet-stream', Attachment::typeOf('application/octet-stream', '<html><script>'));
        self::assertSame('application/octet-stream', Attachment::typeOf('application/octet-stream', '<svg xmlns='));
        self::assertSame('application/zip', Attachment::typeOf('application/zip', '%PDF-1.4'));
    }

    public function testATextFileKeepsItsOwnBytes(): void
    {
        $raw = "From: a@b.example\r\nSubject: x\r\nMIME-Version: 1.0\r\nContent-Type: multipart/mixed; boundary=b\r\n\r\n--b\r\nContent-Type: text/plain\r\n\r\nbody\r\n--b\r\nContent-Type: text/plain\r\nContent-Disposition: attachment; filename=a.txt\r\nContent-Transfer-Encoding: base64\r\n\r\n".base64_encode("ligne — fin\n")."\r\n--b--\r\n";
        $part = Message::from($raw, false)->getAttachmentPart(0);
        self::assertNotNull($part);
        $bytes = new \ReflectionMethod(MailboxReader::class, 'bytes');
        self::assertSame("ligne — fin\n", $bytes->invoke(null, $part));
    }
}
