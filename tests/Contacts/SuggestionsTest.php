<?php

declare(strict_types=1);

namespace App\Tests\Contacts;

use App\Contacts\Suggestions;
use PHPUnit\Framework\TestCase;

final class SuggestionsTest extends TestCase
{
    public function testWordsAreFoundWithoutAccentsAndStartsCountMore(): void
    {
        $text = Suggestions::fold('Bob Lefèvre').' bob@example.org';
        self::assertSame('bob lefevre bob@example.org', $text);
        $score = static fn (string $q): ?float => Suggestions::match($text, array_values(array_filter(explode(' ', Suggestions::fold($q)))));
        self::assertSame(0.0, $score(''));
        self::assertNull($score('alice'));
        self::assertNull($score('bob alice'));
        self::assertGreaterThan($score('efevre'), $score('lefè'));
        self::assertGreaterThan($score('lef'), $score('BOB'));
        self::assertNotNull($score('lef exam'));
    }
}
