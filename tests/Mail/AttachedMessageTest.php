<?php

declare(strict_types=1);

namespace App\Tests\Mail;

use App\Mail\MailboxReader;
use PHPUnit\Framework\TestCase;

final class AttachedMessageTest extends TestCase
{
    public function testAForwardedMessageIsNamedAfterItsSubject(): void
    {
        self::assertSame('Devis révisé encore', MailboxReader::subjectOf("From: a@b.c\r\nSubject: =?UTF-8?Q?Devis_r=C3=A9vis=C3=A9?=\r\n encore\r\n\r\nSubject: not this"));
        self::assertSame('', MailboxReader::subjectOf("From: a@b.c\r\n\r\nSubject: in the body"));
    }
}
