<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Controller\MailboxController;
use PHPUnit\Framework\TestCase;

final class TextAttachmentTest extends TestCase
{
    public function testPlainTextOpensButNothingABrowserWouldRun(): void
    {
        self::assertTrue(MailboxController::isText('text/plain', 'notes.txt'));
        self::assertTrue(MailboxController::isText('text/csv', 'export.csv'));
        self::assertTrue(MailboxController::isText('application/octet-stream', 'server.log'));
        self::assertFalse(MailboxController::isText('text/html', 'page.html'));
        self::assertFalse(MailboxController::isText('image/svg+xml', 'logo.svg'));
        self::assertFalse(MailboxController::isText('application/octet-stream', 'page.html'));
    }
}
