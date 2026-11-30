<?php

declare(strict_types=1);

namespace App\Tests\Theme;

use App\Theme\BuiltinThemes;
use App\Theme\Scheme;
use App\Theme\Theme;
use App\Theme\Token;
use PHPUnit\Framework\TestCase;

final class ThemeTest extends TestCase
{
    public function testInvalidValuesFallBackToTheSchemeDefaults(): void
    {
        $theme = Theme::create('t', 'T', Scheme::Dark, [
            'accent' => '#ff0000',
            'bg' => 'url(https://tracker.example)',
            'unknown-token' => '#000',
        ]);

        self::assertSame('#ff0000', $theme->value(Token::Accent));
        self::assertSame(Scheme::Dark->defaults()['bg'], $theme->value(Token::Background));
        self::assertArrayNotHasKey('unknown-token', $theme->tokens);
    }

    public function testEveryBuiltinThemeIsCompleteAndValid(): void
    {
        foreach (BuiltinThemes::all() as $theme) {
            foreach (Token::cases() as $token) {
                self::assertNotNull(
                    $token->normalize($theme->value($token)),
                    \sprintf('%s: invalid %s', $theme->name, $token->value),
                );
            }
        }
    }

    /**
     * Every built-in theme keeps text readable (WCAG AA, 4.5:1).
     */
    public function testBuiltinThemesHaveReadableContrast(): void
    {
        foreach (BuiltinThemes::all() as $theme) {
            foreach ([
                [Token::Text, Token::Surface],
                [Token::Text, Token::Background],
                [Token::TextMuted, Token::Surface],
                [Token::Text, Token::Sidebar],
                [Token::AccentText, Token::Accent],
                [Token::Text, Token::Selection],
            ] as [$fg, $bg]) {
                $ratio = self::contrast($theme->value($fg), $theme->value($bg));
                self::assertGreaterThanOrEqual(4.5, $ratio, \sprintf('%s: %s on %s is %.2f:1', $theme->name, $fg->value, $bg->value, $ratio));
            }
        }
    }

    private static function contrast(string $a, string $b): float
    {
        [$la, $lb] = [self::luminance($a), self::luminance($b)];

        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    private static function luminance(string $hex): float
    {
        $rgb = array_map(static fn (string $c): float => hexdec($c) / 255, str_split(substr($hex, 1, 6), 2));
        $lin = array_map(static fn (float $c): float => $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4, $rgb);

        return 0.2126 * $lin[0] + 0.7152 * $lin[1] + 0.0722 * $lin[2];
    }

    public function testDeclarationsAreOnlyCustomProperties(): void
    {
        $css = BuiltinThemes::all()['paper']->declarations();

        self::assertStringContainsString('color-scheme: light;', $css);
        self::assertStringContainsString('--mb-accent: #a14b2a;', $css);
        self::assertStringNotContainsString('url(', $css);
        self::assertStringNotContainsString('}', $css);
    }
}
