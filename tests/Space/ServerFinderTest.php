<?php

declare(strict_types=1);

namespace App\Tests\Space;

use App\Space\ServerFinder;
use PHPUnit\Framework\TestCase;

final class ServerFinderTest extends TestCase
{
    public function testReadsTheEncryptedServers(): void
    {
        $xml = '<clientConfig><emailProvider id="x.example"><incomingServer type="pop3"><hostname>pop.x.example</hostname><port>995</port><socketType>SSL</socketType></incomingServer>'
            .'<incomingServer type="imap"><hostname>plain.x.example</hostname><port>143</port><socketType>plain</socketType></incomingServer>'
            .'<incomingServer type="imap"><hostname>IMAP.x.example</hostname><port>993</port><socketType>SSL</socketType></incomingServer>'
            .'<outgoingServer type="smtp"><hostname>smtp.x.example</hostname><port>587</port><socketType>STARTTLS</socketType></outgoingServer></emailProvider></clientConfig>';
        self::assertSame(['imapHost' => 'imap.x.example', 'imapPort' => 993, 'smtpHost' => 'smtp.x.example', 'smtpPort' => 587], ServerFinder::read($xml));
        self::assertNull(ServerFinder::read('<!DOCTYPE x [<!ENTITY e SYSTEM "file:///etc/passwd">]>'.$xml));
        self::assertNull(ServerFinder::read('nope'));
        self::assertNull(ServerFinder::read(str_replace('IMAP.x.example', '127.0.0.1/..', $xml)));
    }
}
