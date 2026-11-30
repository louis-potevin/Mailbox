<?php

declare(strict_types=1);

namespace App\Beta;

/** Links that show one address and open another. */
final class LinkCheck
{
    private const int MAX = 5;

    /**
     * @return list<array{shown: string, real: string}>
     */
    public static function misleading(string $html): array
    {
        if (!str_contains($html, '<a')) {
            return [];
        }
        $found = [];
        $document = \Dom\HTMLDocument::createFromString('<!doctype html><body>'.$html, \LIBXML_NOERROR, 'UTF-8');
        foreach ($document->getElementsByTagName('a') as $link) {
            $real = self::host((string) $link->getAttribute('href'));
            $text = trim((string) $link->textContent);
            if (null === $real || 1 !== preg_match('#^(?:https?://)?((?:[\p{L}\p{N}-]+\.)+\p{L}{2,24})(?::\d+)?(?:[/?\#]\S*)?$#iu', $text, $m)) {
                continue;
            }
            $shown = self::normal($m[1]);
            if (!self::related($shown, $real)) {
                $found[$shown.' '.$real] = ['shown' => $shown, 'real' => $real];
            }
            if (\count($found) >= self::MAX) {
                break;
            }
        }

        return array_values($found);
    }

    private static function host(string $url): ?string
    {
        if (1 !== preg_match('#^https?://#i', $url)) {
            return null;
        }
        $host = parse_url($url, \PHP_URL_HOST);

        return \is_string($host) && '' !== $host ? self::normal($host) : null;
    }

    private static function normal(string $host): string
    {
        $host = mb_strtolower(rtrim($host, '.'));
        $ascii = idn_to_ascii($host);

        return (string) preg_replace('/^www\./', '', false === $ascii ? $host : $ascii);
    }

    /** The same site: one is the other, or a part of it. */
    private static function related(string $a, string $b): bool
    {
        return $a === $b || str_ends_with($a, '.'.$b) || str_ends_with($b, '.'.$a);
    }
}
