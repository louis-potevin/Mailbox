<?php

declare(strict_types=1);

namespace App\Contacts;

use App\Entity\Contact;

/**
 * Contacts as vCard, the format every address book reads: 4.0 written,
 * 2.1 to 4.0 read.
 */
final class VCard
{
    /**
     * @param iterable<Contact> $contacts
     */
    public static function write(iterable $contacts): string
    {
        $text = '';
        foreach ($contacts as $c) {
            $lines = ['BEGIN:VCARD', 'VERSION:4.0', 'FN:'.self::escape($c->label()), 'EMAIL:'.self::escape($c->address)];
            foreach (['ORG' => $c->organization, 'TEL' => $c->phone, 'NOTE' => $c->notes, 'CATEGORIES' => implode(',', array_map(self::escape(...), $c->groups))] as $key => $value) {
                if ('' !== $value) {
                    $lines[] = $key.':'.('CATEGORIES' === $key ? $value : self::escape($value));
                }
            }
            $lines[] = 'END:VCARD';
            $text .= implode("\r\n", array_map(self::fold(...), $lines))."\r\n";
        }

        return $text;
    }

    /**
     * One entry per address found; cards without one are skipped.
     *
     * @return list<array{address: string, name: string, organization: string, phone: string, notes: string, groups: list<string>}>
     */
    public static function read(string $text): array
    {
        if (!mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
        }
        // Quoted-printable soft breaks (2.1), then folded lines.
        $text = (string) preg_replace('/=\r?\n/', '', str_replace("\u{FEFF}", '', $text));
        $text = (string) preg_replace('/\r?\n[ \t]/', '', $text);
        $contacts = [];
        preg_match_all('/^BEGIN:VCARD\s*$(.*?)^END:VCARD\s*$/ims', $text, $cards);
        foreach ($cards[1] as $card) {
            $values = ['FN' => '', 'N' => '', 'ORG' => '', 'TEL' => '', 'NOTE' => '', 'CATEGORIES' => ''];
            $addresses = [];
            foreach (preg_split('/\r?\n/', $card) ?: [] as $line) {
                if (1 !== preg_match('/^(?:[A-Za-z0-9-]+\.)?([A-Za-z-]+)((?:;[^:]*)?):(.*)$/', $line, $m)) {
                    continue;
                }
                $key = strtoupper($m[1]);
                $value = false !== stripos($m[2], 'QUOTED-PRINTABLE') ? quoted_printable_decode($m[3]) : $m[3];
                if ('EMAIL' === $key) {
                    $addresses[] = mb_strtolower(trim(self::unescape($value)));
                } elseif (isset($values[$key]) && '' === $values[$key]) {
                    $values[$key] = trim(\in_array($key, ['N', 'ORG', 'CATEGORIES'], true) ? $value : self::unescape($value));
                }
            }
            $name = $values['FN'];
            if ('' === $name && '' !== $values['N']) {
                [$last, $first] = explode(';', $values['N']) + ['', ''];
                $name = trim(self::unescape($first).' '.self::unescape($last));
            }
            foreach (array_unique($addresses) as $address) {
                if (false !== filter_var($address, \FILTER_VALIDATE_EMAIL)) {
                    $contacts[] = [
                        'address' => mb_substr($address, 0, 254), 'name' => mb_substr($name, 0, 120),
                        'organization' => mb_substr(self::unescape(strtok($values['ORG'], ';') ?: ''), 0, 120),
                        'phone' => mb_substr($values['TEL'], 0, 40), 'notes' => mb_substr($values['NOTE'], 0, 2000),
                        'groups' => Contact::groupsFrom(implode(',', array_map(self::unescape(...), preg_split('/(?<!\\\\),/', $values['CATEGORIES']) ?: []))),
                    ];
                }
            }
        }

        return $contacts;
    }

    private static function escape(string $value): string
    {
        return str_replace(['\\', "\r", "\n", ',', ';'], ['\\\\', '', '\\n', '\\,', '\\;'], $value);
    }

    private static function unescape(string $value): string
    {
        return (string) preg_replace_callback('/\\\\(.)/', static fn (array $m): string => 'n' === strtolower($m[1]) ? "\n" : $m[1], $value);
    }

    /** At most 75 bytes per line, without cutting a character. */
    private static function fold(string $line): string
    {
        $folded = '';
        while (\strlen($line) > 75) {
            $part = mb_strcut($line, 0, 74, 'UTF-8');
            $folded .= $part."\r\n ";
            $line = substr($line, \strlen($part));
        }

        return $folded.$line;
    }
}
