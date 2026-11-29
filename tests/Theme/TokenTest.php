<?php

declare(strict_types=1);

namespace App\Tests\Theme;

use App\Theme\Token;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TokenTest extends TestCase
{
    #[DataProvider('validColors')]
    public function testAcceptsColors(string $value): void
    {
        self::assertNotNull(Token::Accent->normalize($value));
    }

    /**
     * @return iterable<array{string}>
     */
    public static function validColors(): iterable
    {
        yield ['#fff'];
        yield ['#FFFFFF'];
        yield ['#11223344'];
        yield ['rgb(10, 20, 30)'];
        yield ['rgb(10 20 30 / 50%)'];
        yield ['hsl(210, 50%, 40%)'];
        yield ['hsla(210 50% 40% / 0.5)'];
    }

    /**
     * A theme shared on the instance must not be able to inject CSS.
     */
    #[DataProvider('hostileValues')]
    public function testRejectsAnythingThatIsNotAPlainValue(Token $token, string $value): void
    {
        self::assertNull($token->normalize($value));
    }

    /**
     * @return iterable<array{Token, string}>
     */
    public static function hostileValues(): iterable
    {
        yield 'remote load' => [Token::Background, 'url(https://tracker.example/x.png)'];
        yield 'closing the rule' => [Token::Accent, '#fff; } body { display:none'];
        yield 'comment' => [Token::Text, '#000 /* */'];
        yield 'expression' => [Token::Text, 'expression(alert(1))'];
        yield 'var injection' => [Token::Accent, 'var(--x)'];
        yield 'named color' => [Token::Accent, 'red'];
        yield 'bad hex length' => [Token::Accent, '#12345'];
        yield 'radius in percent' => [Token::Radius, '50%'];
        yield 'radius too large' => [Token::Radius, '999px'];
        yield 'unreadable font size' => [Token::FontSize, '4px'];
        yield 'huge font size' => [Token::FontSize, '3rem'];
        yield 'arbitrary font' => [Token::Font, 'Comic Sans MS'];
        yield 'font stack' => [Token::Font, 'system-ui, sans-serif'];
        yield 'arbitrary shadow' => [Token::Shadow, '0 0 0 9999px red'];
    }

    public function testExpandsFontAndShadowKeys(): void
    {
        self::assertStringContainsString('serif', Token::Font->css('serif'));
        self::assertSame('none', Token::Shadow->css('none'));
        self::assertSame('--mb-accent-soft', Token::AccentSoft->cssName());
    }
}
