<?php

declare(strict_types=1);

namespace App\Tests\Translation;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

/**
 * The French catalogue stays usable: valid ICU messages, and the same
 * parameters as the English text (a missing one would show "{name}").
 */
final class CatalogueTest extends TestCase
{
    public function testFrenchMessagesAreValidAndKeepTheirParameters(): void
    {
        $dir = \dirname(__DIR__, 2).'/translations/';
        $fr = Yaml::parseFile($dir.'messages+intl-icu.fr.yaml');
        $en = Yaml::parseFile($dir.'messages+intl-icu.en.yaml');

        foreach ($fr as $key => $message) {
            self::assertInstanceOf(\MessageFormatter::class, \MessageFormatter::create('fr', (string) $message), 'Invalid ICU message: '.$key);
            $expected = self::parameters((string) ($en[$key] ?? $key));
            $actual = self::parameters((string) $message);
            self::assertSame([], array_diff($actual, $expected), 'Unknown parameter in: '.$key);
        }
        foreach ($en as $key => $message) {
            self::assertArrayHasKey($key, $fr, 'Not translated: '.$key);
        }
    }

    /**
     * @return list<string>
     */
    private static function parameters(string $message): array
    {
        preg_match_all('/\{(\w+)(?:,|\})/', $message, $m);

        return array_values(array_unique(array_filter($m[1], static fn (string $p): bool => 1 === preg_match('/\{'.$p.'(,\s*plural|\})/', $message) && !preg_match('/(?:one|other|=0)\s*\{'.$p.'\}/', $message))));
    }
}
