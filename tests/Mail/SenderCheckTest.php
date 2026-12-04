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

    public function testLookAlikeDomainMixingScripts(): void
    {
        // "pаypal.com" — the "а" is Cyrillic U+0430, not Latin "a".
        $cyrillic = "p\u{0430}ypal.com";
        self::assertSame($cyrillic, SenderCheck::lookalike(new Address('billing@'.$cyrillic)));
        // "αpple.com" — the "α" is Greek U+03B1.
        $greek = "\u{03B1}pple.com";
        self::assertSame($greek, SenderCheck::lookalike(new Address('store@'.$greek)));
        // The punycode form of the same domain is decoded and flagged too.
        $ascii = idn_to_ascii($cyrillic, \IDNA_DEFAULT, \INTL_IDNA_VARIANT_UTS46);
        self::assertIsString($ascii);
        self::assertStringStartsWith('xn--', $ascii);
        self::assertSame($cyrillic, SenderCheck::lookalike(new Address('billing@'.$ascii)));
    }

    public function testPlainDomainsAreNotFlagged(): void
    {
        self::assertNull(SenderCheck::lookalike(new Address('alice@mail.test')));
        self::assertNull(SenderCheck::lookalike(new Address('team@paypal.com')));
        // A real single-script domain (all Cyrillic) is left alone.
        self::assertNull(SenderCheck::lookalike(new Address("info@\u{043F}\u{043E}\u{0447}\u{0442}\u{0430}.\u{0440}\u{0444}")));
        // All Greek.
        self::assertNull(SenderCheck::lookalike(new Address("a@\u{03B5}\u{03BB}\u{03BB}\u{03B1}\u{03B4}\u{03B1}.gr")));
        self::assertNull(SenderCheck::lookalike(null));
        self::assertNull(SenderCheck::lookalike(new Address('weird-no-at-sign')));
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
