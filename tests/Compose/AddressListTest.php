<?php

declare(strict_types=1);

namespace App\Tests\Compose;

use App\Compose\AddressList;
use App\Compose\BodySanitizer;
use PHPUnit\Framework\TestCase;

final class AddressListTest extends TestCase
{
    public function testNamesWithCommasAndDuplicates(): void
    {
        [$valid, $invalid] = AddressList::parse('"Doe, John" <J@x.org>; bob@y.org, bob@y.org, nonsense, a@b');

        self::assertSame(['j@x.org', 'bob@y.org'], array_map(static fn ($a) => $a->address, $valid));
        self::assertSame('Doe, John', $valid[0]->name);
        self::assertSame(['nonsense', 'a@b'], $invalid);
    }

    public function testBodyIsCleanedAndHasAText(): void
    {
        $sanitizer = new BodySanitizer();
        $html = $sanitizer->html('<p onclick="x()">Hi <b>Bob</b></p><script>1</script><blockquote>old</blockquote>');

        self::assertStringNotContainsString('script', $html);
        self::assertStringNotContainsString('onclick', $html);
        self::assertStringContainsString('> old', $sanitizer->text($html));
    }
}
