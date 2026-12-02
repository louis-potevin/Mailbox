<?php

declare(strict_types=1);

namespace App\Tests\Compose;

use App\Compose\Composer;
use PHPUnit\Framework\TestCase;

final class DirectedTest extends TestCase
{
    public function testEachParagraphTakesTheDirectionOfItsWords(): void
    {
        self::assertSame(
            '<p dir="auto">Bonjour</p><p dir="auto">مرحبا</p><ul><li dir="auto">un</li></ul><pre>code</pre>',
            Composer::directed('<p>Bonjour</p><p>مرحبا</p><ul><li>un</li></ul><pre>code</pre>'),
        );
    }

    public function testADirectionAlreadyGivenIsKept(): void
    {
        self::assertSame('<p dir="rtl" class="x">שלום</p>', Composer::directed('<p dir="rtl" class="x">שלום</p>'));
    }
}
