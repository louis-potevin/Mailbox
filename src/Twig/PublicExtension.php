<?php

declare(strict_types=1);

namespace App\Twig;

use App\Api\PublicUrl;
use Twig\Attribute\AsTwigFilter;
use Twig\Attribute\AsTwigFunction;

final readonly class PublicExtension
{
    public function __construct(private PublicUrl $url)
    {
    }

    #[AsTwigFunction('public_url')]
    public function url(): string
    {
        return $this->url->base();
    }

    /** `code` in a line of text; everything else is escaped. */
    #[AsTwigFilter('doc_inline', isSafe: ['html'])]
    public static function inline(string $text): string
    {
        return (string) preg_replace('/`([^`]+)`/', '<code>$1</code>', htmlspecialchars($text, \ENT_QUOTES | \ENT_SUBSTITUTE));
    }

    #[AsTwigFilter('doc_json')]
    public static function json(string $json): string
    {
        $pretty = json_encode(json_decode($json), \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE);

        return str_replace('    ', '  ', (string) $pretty);
    }
}
