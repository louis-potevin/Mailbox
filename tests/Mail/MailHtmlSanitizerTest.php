<?php

declare(strict_types=1);

namespace App\Tests\Mail;

use App\Mail\MailHtmlSanitizer;
use App\Twig\MailExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MailHtmlSanitizerTest extends TestCase
{
    #[DataProvider('hostile')]
    public function testHostileMarkup(string $html): void
    {
        $clean = strtolower(new MailHtmlSanitizer()->sanitize($html, true));

        foreach (['<script', 'onerror', 'onclick', 'onload', 'javascript:', '<iframe', '<form', '<object', '<meta', '<base', '<link', 'vbscript:', '<svg'] as $forbidden) {
            self::assertStringNotContainsString($forbidden, $clean);
        }
    }

    /**
     * @return iterable<array{string}>
     */
    public static function hostile(): iterable
    {
        yield ['<script>alert(1)</script>'];
        yield ['<img src=x onerror=alert(1)>'];
        yield ['<a href="java&#115;cript:alert(1)">x</a>'];
        yield ['<a href=" javascript:alert(1)">x</a>'];
        yield ['<svg onload=alert(1)><script>1</script></svg>'];
        yield ['<math><mtext><table><mglyph><style><img src=x onerror=alert(1)>'];
        yield ['<form action=//evil><input name=password></form>'];
        yield ['<meta http-equiv=refresh content="0;url=//evil"><base href=//evil>'];
        yield ['<iframe srcdoc="<script>1</script>"></iframe><object data=x></object>'];
    }

    public function testRemoteImagesOnlyWhenAsked(): void
    {
        $html = '<img src="https://track.example/x.gif"><img src="data:image/png;base64,AA==">';

        self::assertStringNotContainsString('track.example', new MailHtmlSanitizer()->sanitize($html, false));
        self::assertStringContainsString('track.example', new MailHtmlSanitizer()->sanitize($html, true));
    }

    public function testPlainTextIsEscapedAndLinked(): void
    {
        $html = MailExtension::mailText("<b>x</b> \"https://a.example/?q=1&r=2\"\n> quoted");

        self::assertStringContainsString('&lt;b&gt;', $html);
        self::assertStringContainsString('href="https://a.example/?q=1&amp;r=2"', $html);
        self::assertStringContainsString('<blockquote class="quoted">quoted', $html);
    }
}
