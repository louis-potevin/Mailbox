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
