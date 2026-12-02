<?php

declare(strict_types=1);

namespace App\Tests\Mail;

use App\Mail\Address;
use App\Mail\SenderCheck;
use PHPUnit\Framework\TestCase;

final class SenderCheckTest extends TestCase
{
    public function testAddressInTheNameThatIsNotTheRealOne(): void
    {
        self::assertSame('security@bank.example', SenderCheck::disguised(new Address('x@elsewhere.example', 'security@bank.example')));
        self::assertSame('security@bank.example', SenderCheck::disguised(new Address('x@elsewhere.example', 'Bank (security@bank.example)')));
        self::assertNull(SenderCheck::disguised(new Address('alice@mail.test', 'alice@mail.test')));
        self::assertNull(SenderCheck::disguised(new Address('alice@mail.test', 'ALICE@mail.test')));
        self::assertNull(SenderCheck::disguised(new Address('alice@mail.test', 'Alice Martin')));
        self::assertNull(SenderCheck::disguised(null));
    }

    public function testAnswersGoingToAnotherOrganisation(): void
    {
        $from = new Address('news@mail.shop.example');
        self::assertNull(SenderCheck::answersElsewhere($from, []));
        self::assertNull(SenderCheck::answersElsewhere($from, [new Address('help@shop.example')]));
        self::assertSame('ceo.office@free-mail.example', SenderCheck::answersElsewhere($from, [new Address('ceo.office@free-mail.example')]));
        self::assertNull(SenderCheck::answersElsewhere(new Address('a@news.bbc.co.uk'), [new Address('b@bbc.co.uk')]));
        self::assertSame('b@other.co.uk', SenderCheck::answersElsewhere(new Address('a@bbc.co.uk'), [new Address('b@other.co.uk')]));
    }
}
