<?php

declare(strict_types=1);

namespace App\Compose;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Cleans the HTML written in the editor before it is sent, and derives the
 * plain-text version every message carries.
 */
final class BodySanitizer
{
    public function html(string $html): string
    {
        $config = (new HtmlSanitizerConfig())
            ->allowSafeElements()
            ->allowAttribute('style', ['p', 'div', 'span', 'blockquote', 'td', 'th', 'table'])
            ->allowAttribute('data-quote', ['div'])
            ->allowLinkSchemes(['http', 'https', 'mailto'])
            ->allowMediaSchemes(['data'])
            ->allowRelativeLinks(false)
            ->allowRelativeMedias(false)
            ->forceAttribute('a', 'rel', 'noopener noreferrer')
            ->withMaxInputLength(2_000_000);

        return trim((new HtmlSanitizer($config))->sanitize($html));
    }

    public function text(string $html): string
    {
        $text = preg_replace([
            '#<(br)\s*/?>#i',
            '#</(p|div|h[1-6]|li|tr|blockquote)>#i',
            '#<li[^>]*>#i',
            '#<a\s[^>]*href="(https?://[^"]+)"[^>]*>(.*?)</a>#is',
        ], ["\n", "\n", '- ', '$2 <$1>'], $html) ?? $html;
        // Quoted parts get "> " like plain-text mail clients do.
        $text = preg_replace_callback('#<blockquote[^>]*>(.*?)</blockquote>#is', static function (array $m): string {
            $inner = trim(html_entity_decode(strip_tags($m[1]), \ENT_QUOTES | \ENT_HTML5, 'UTF-8'));

            return "\n".preg_replace('/^/m', '> ', $inner)."\n";
        }, $text) ?? $text;
        $text = html_entity_decode(strip_tags($text), \ENT_QUOTES | \ENT_HTML5, 'UTF-8');
        $text = preg_replace("/[ \t]+\n/", "\n", $text) ?? $text;

        return trim(preg_replace("/\n{3,}/", "\n\n", $text) ?? $text)."\n";
    }
}
