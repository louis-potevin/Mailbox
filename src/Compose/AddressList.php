<?php

declare(strict_types=1);

namespace App\Compose;

use App\Mail\Address;

/**
 * Parses what users type in To, Cc and Bcc:
 * "Alice Martin <alice@example.org>, bob@example.org; "Doe, John" <j@x.org>".
 */
final class AddressList
{
    public const int MAX = 100;

    /**
     * @return array{0: list<Address>, 1: list<string>} valid addresses, invalid pieces
     */
    public static function parse(string $input): array
    {
        $valid = [];
        $invalid = [];
        foreach (self::split($input) as $piece) {
            $piece = trim($piece);
            if ('' === $piece) {
                continue;
            }
            $name = '';
            $email = $piece;
            if (1 === preg_match('/^(.*)<([^<>]+)>$/s', $piece, $m)) {
                $name = trim($m[1], " \t\"'");
                $email = trim($m[2]);
            }
            if (false === filter_var($email, \FILTER_VALIDATE_EMAIL, \FILTER_FLAG_EMAIL_UNICODE) || mb_strlen($email) > 254) {
                $invalid[] = $piece;
                continue;
            }
            $valid[mb_strtolower($email)] = new Address(mb_strtolower($email), mb_substr($name, 0, 120));
        }

        return [array_values($valid), $invalid];
    }

    /**
     * Splits on commas and semicolons outside quotes and angle brackets.
     *
     * @return list<string>
     */
    private static function split(string $input): array
    {
        $pieces = [];
        $current = '';
        $quoted = false;
        $angle = false;
        foreach (mb_str_split($input) as $char) {
            if ('"' === $char) {
                $quoted = !$quoted;
            } elseif ('<' === $char && !$quoted) {
                $angle = true;
            } elseif ('>' === $char && !$quoted) {
                $angle = false;
            } elseif ((',' === $char || ';' === $char) && !$quoted && !$angle) {
                $pieces[] = $current;
                $current = '';
                continue;
            }
            $current .= $char;
        }
        $pieces[] = $current;

        return $pieces;
    }

    /**
     * @param list<Address> $addresses
     */
    public static function format(array $addresses): string
    {
        return implode(', ', array_map(static fn (Address $a): string => (string) $a, $addresses));
    }
}
