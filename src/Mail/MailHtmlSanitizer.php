<?php

declare(strict_types=1);

namespace App\Mail;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Makes the HTML of a received message safe to display.
 *
 * Two layers protect the reader:
 * 1. this sanitizer keeps an allow-list of elements and attributes (no
 *    scripts, forms, frames or event handlers; links limited to http, https
 *    and mailto) and drops remote images unless the reader asked for them;
 * 2. the result is shown in a sandboxed iframe whose own Content Security
 *    Policy forbids scripts and any remote load (see MailDocument).
 *
 * Inline "style" attributes are kept because most formatted mail depends on
 * them. CSS cannot run code, and its only dangerous feature, loading remote
 * URLs (tracking pixels through background images), is blocked by the
 * iframe's policy even when the sanitizer lets the attribute through.
 */
final class MailHtmlSanitizer
{
    private const int MAX_INPUT = 2_000_000;

    public function sanitize(string $html, bool $allowRemoteImages): string
    {
        $config = new HtmlSanitizerConfig()
            ->allowSafeElements()
            ->allowAttribute('style', '*')
            ->allowAttribute('data-quote', ['div'])
            ->allowLinkSchemes(['http', 'https', 'mailto'])
            ->allowMediaSchemes($allowRemoteImages ? ['https', 'http', 'data', 'cid'] : ['data', 'cid'])
            ->allowRelativeLinks(false)
            ->allowRelativeMedias(false)
            ->forceAttribute('a', 'rel', 'noopener noreferrer nofollow')
            ->forceAttribute('a', 'target', '_blank')
            ->withMaxInputLength(self::MAX_INPUT);

        return new HtmlSanitizer($config)->sanitize($html);
    }

    /**
     * Whether the message loads images from the internet (so that the reader
     * can be offered to show them).
     */
    public function hasRemoteImages(string $html): bool
    {
        return 1 === preg_match('/<img\b[^>]*\bsrc\s*=\s*["\']?\s*https?:/i', $html)
            || 1 === preg_match('/url\(\s*["\']?\s*https?:/i', $html);
    }
}
