<?php

declare(strict_types=1);

namespace App\Tests\Compose;

use App\Compose\Composer;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mailer\Exception\TransportException;

final class SendErrorTest extends TestCase
{
    public function testAnUnknownRecipientIsNamed(): void
    {
        $e = new TransportException('Expected response code "250/251/252" but got code "550", with message "550 5.1.1 <hugo@mail.test>: Recipient address rejected: User unknown in virtual mailbox table".');
        self::assertSame(['{address} does not exist: check the address.', ['address' => 'hugo@mail.test']], Composer::explain($e));
    }

    public function testMalwareIsNotBlamedOnARecipient(): void
    {
        $e = new TransportException('Expected response code "250" but got code "554", with message "554 5.7.1 Message refused: it contains malware."');
        self::assertSame('The message was refused: an attachment contains malware. Remove it and send again.', Composer::explain($e)[0]);
    }

    public function testOnlyWhatTheServerSaidIsShown(): void
    {
        $e = new TransportException('Expected response code "354" but got code "451", with message "451 4.3.0 Try later".');
        self::assertSame(['The message could not be sent: {reply}', ['reply' => '451 4.3.0 Try later']], Composer::explain($e));
    }
}
