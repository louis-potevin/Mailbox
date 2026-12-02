<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Controller\MailboxesController;
use PHPUnit\Framework\TestCase;

final class MailboxAddressTest extends TestCase
{
    public function testTheAddressIsMadeOfANameAndADomainFromTheList(): void
    {
        self::assertSame('jean@gmail.com', MailboxesController::address(' Jean ', 'gmail.com', ''));
        self::assertSame('lucie@exemple.org', MailboxesController::address('lucie', '', '@Exemple.org'));
        // A whole address typed in the name wins over the list.
        self::assertSame('anne@work.example', MailboxesController::address('anne@work.example', 'gmail.com', ''));
        self::assertNull(MailboxesController::address('  ', 'gmail.com', ''));
    }
}
