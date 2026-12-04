<?php

declare(strict_types=1);

namespace App\Mail;

/**
 * Signs of a message pretending to be someone else, shown to the reader.
 * Only what can be told for sure from the headers: no guessing on content.
 */
final class SenderCheck
{
    /**
     * An address written in the display name that is not the real one:
     * "billing@bank.example <someone@elsewhere.example>".
     */
    public static function disguised(?Address $from): ?string
    {
        if (null === $from || 1 !== preg_match('/[A-Z0-9._%+-]+@[A-Z0-9-]+(?:\.[A-Z0-9-]+)+/i', $from->name, $m)) {
            return null;
        }

        return mb_strtolower($m[0]) === mb_strtolower($from->address) ? null : $m[0];
    }

    /**
     * A sender domain built to look like another name: a label that mixes
     * Latin letters with Cyrillic or Greek ones (e.g. "pаypal.com" with a
     * Cyrillic "а"), the classic look-alike trick. Returns the domain to show,
     * in its readable form, or null. A domain written wholly in one script
     * (a real Greek or Cyrillic address) is left alone.
     */
    public static function lookalike(?Address $from): ?string
    {
        if (null === $from) {
            return null;
        }
        $at = strrpos($from->address, '@');
        if (false === $at) {
            return null;
        }
        $domain = mb_strtolower(substr($from->address, $at + 1));
        $readable = idn_to_utf8($domain, \IDNA_DEFAULT, \INTL_IDNA_VARIANT_UTS46);
        $domain = false === $readable ? $domain : $readable;
        foreach (explode('.', $domain) as $label) {
            $latin = 1 === preg_match('/\p{Latin}/u', $label);
            $other = 1 === preg_match('/\p{Cyrillic}|\p{Greek}/u', $label);
            if ($latin && $other) {
                return $domain;
            }
        }

        return null;
    }

    /**
     * Where answers go, when it is another organisation than the sender's.
     *
     * @param list<Address> $replyTo
     */
    public static function answersElsewhere(?Address $from, array $replyTo): ?string
    {
        if (null === $from || [] === $replyTo) {
            return null;
        }
        $domain = self::organisation($from->address);
        foreach ($replyTo as $address) {
            if (self::organisation($address->address) !== $domain) {
                return $address->address;
            }
        }

        return null;
    }

    /**
     * The domain someone registered, near enough: the last two labels, or
     * three under a short second level (co.uk, com.au, gouv.fr).
     */
    private static function organisation(string $address): string
    {
        $labels = explode('.', mb_strtolower(substr($address, (int) strrpos($address, '@') + 1)));
        $keep = \count($labels) >= 3 && \strlen($labels[\count($labels) - 2]) <= 4 && 2 === \strlen($labels[\count($labels) - 1]) ? 3 : 2;

        return implode('.', \array_slice($labels, -$keep));
    }
}
