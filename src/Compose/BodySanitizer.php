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
        $config = new HtmlSanitizerConfig()
            ->allowSafeElements()
            ->allowAttribute('style', ['p', 'div', 'span', 'blockquote', 'td', 'th', 'table'])
            ->allowAttribute('data-quote', ['div'])
            ->allowLinkSchemes(['http', 'https', 'mailto'])
            ->allowMediaSchemes(['data'])
            ->allowRelativeLinks(false)
            ->allowRelativeMedias(false)
            ->forceAttribute('a', 'rel', 'noopener noreferrer')
            ->withMaxInputLength(40_000_000);

        return trim(new HtmlSanitizer($config)->sanitize($html));
    }

    public function text(string $html): string
    {
        $document = \Dom\HTMLDocument::createFromString('<!doctype html><meta charset=utf-8><body>'.$html, \LIBXML_NOERROR);
        $text = $this->render($document->body ?? $document);

        return trim(preg_replace(["/[ \t\x{a0}]+\n/u", "/\n{3,}/"], ["\n", "\n\n"], $text) ?? $text)."\n";
    }

    private function render(\Dom\Node $node): string
    {
        $text = '';
        foreach ($node->childNodes as $child) {
            if ($child instanceof \Dom\Text) {
                $text .= preg_replace('/\s+/', ' ', $child->data);
                continue;
            }
            if (!$child instanceof \Dom\Element) {
                continue;
            }
            $inner = $this->render($child);
            $href = $child->getAttribute('href') ?? '';
            $text .= match ($child->localName) {
                'br' => "\n",
                'p', 'div', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'tr', 'ul', 'ol', 'table', 'pre' => rtrim($inner)."\n",
                'li' => '- '.trim($inner)."\n",
                // Quoted the way plain-text mail does.
                'blockquote' => preg_replace('/^/m', '> ', trim($inner))."\n",
                'a' => str_starts_with($href, 'http') && !str_contains($inner, $href) ? $inner.' <'.$href.'>' : $inner,
                'style', 'script', 'head' => '',
                default => $inner,
            };
        }

        return $text;
    }
}
