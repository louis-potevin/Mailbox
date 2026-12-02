<?php

declare(strict_types=1);

namespace App\Tests\Translation;

use App\Locale\Locales;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

/**
 * Every catalogue stays usable: valid ICU messages, and the same parameters
 * as the English text (a missing one would show "{name}"). French is
 * complete; the other languages may lag behind and show English meanwhile.
 */
final class CatalogueTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function locales(): iterable
    {
        foreach (array_diff(Locales::CODES, ['en']) as $locale) {
            yield $locale => [$locale];
        }
    }

    #[DataProvider('locales')]
    public function testMessagesAreValidAndKeepTheirParameters(string $locale): void
    {
        $dir = \dirname(__DIR__, 2).'/translations/';
        $fr = Yaml::parseFile($dir.'messages+intl-icu.'.$locale.'.yaml');
        $en = Yaml::parseFile($dir.'messages+intl-icu.en.yaml');

        foreach ($fr as $key => $message) {
            self::assertInstanceOf(\MessageFormatter::class, \MessageFormatter::create($locale, (string) $message), 'Invalid ICU message: '.$key);
            $expected = self::parameters((string) ($en[$key] ?? $key));
            $actual = self::parameters((string) $message);
            self::assertSame([], array_diff($actual, $expected), 'Unknown parameter in: '.$key);
        }
        if ('fr' === $locale) {
            foreach ($en as $key => $message) {
                self::assertArrayHasKey($key, $fr, 'Not translated: '.$key);
            }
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
