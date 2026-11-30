<?php

declare(strict_types=1);

namespace App\Tests\Documentation;

use PHPUnit\Framework\TestCase;

/** Both languages say the same things: same pages, parameters, links, code. */
final class PagesTest extends TestCase
{
    public function testLanguagesMatch(): void
    {
        $root = \dirname(__DIR__, 2).'/content';
        foreach (['docs', 'legal'] as $kind) {
            $names = static fn (string $l): array => array_map(basename(...), glob("{$root}/{$kind}/{$l}/*.md") ?: []);
            self::assertSame($names('fr'), $names('en'));
            foreach ($names('fr') as $name) {
                $fr = (string) file_get_contents("{$root}/{$kind}/fr/{$name}");
                $en = (string) file_get_contents("{$root}/{$kind}/en/{$name}");
                self::assertMatchesRegularExpression('/\A---\ntitle: .+\ndescription: .+\n---\n/', $en, $name);
                foreach (['/(?<![$\w"\'`])\{[a-z_]+\}/', '/^```\w*$/m', '/^#{1,3} /m', '/\]\(([^)]+)\)/', '/^\|.*\|$/m'] as $pattern) {
                    preg_match_all($pattern, $fr, $a);
                    preg_match_all($pattern, $en, $b);
                    if (str_contains($pattern, '\|')) {
                        self::assertCount(\count($a[0]), $b[0], "{$kind}/{$name}: {$pattern}");
                        continue;
                    }
                    sort($a[\count($a) - 1]);
                    sort($b[\count($b) - 1]);
                    self::assertSame($a[\count($a) - 1], $b[\count($b) - 1], "{$kind}/{$name}: {$pattern}");
                }
            }
        }
    }

    public function testLinksLeadSomewhere(): void
    {
        $root = \dirname(__DIR__, 2).'/content';
        $legal = array_map(static fn (string $f): string => basename($f, '.md'), glob($root.'/legal/fr/*.md') ?: []);
        $docs = [...array_map(static fn (string $f): string => basename($f, '.md'), glob($root.'/docs/fr/*.md') ?: []), 'reference'];
        foreach (glob($root.'/*/*/*.md') ?: [] as $file) {
            preg_match_all('/\]\(([^)]+)\)/', (string) file_get_contents($file), $m);
            foreach ($m[1] as $link) {
                if (str_starts_with($link, 'http') || str_starts_with($link, '{')) {
                    continue;
                }
                $known = \in_array($link, ['/cancel', '/withdraw', '/pricing'], true) || (1 === preg_match('#^/legal/([a-z]+)$#', $link, $l) && \in_array($l[1], $legal, true)) || \in_array($link, $docs, true);
                self::assertTrue($known, basename(\dirname($file)).'/'.basename($file).': '.$link);
            }
        }
    }
}
