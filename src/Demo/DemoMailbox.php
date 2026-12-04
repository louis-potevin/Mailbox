<?php

declare(strict_types=1);

namespace App\Demo;

/**
 * The demonstration mailbox shown on the home page and seeded into the
 * development mailboxes. The *structure* (who writes to whom, in which folder,
 * with which attachments, in which order) lives here and never changes; the
 * *words* are translated for every language in content/<locale>.php, so both
 * the marketing reproductions and the dev data appear in the reader's language.
 * content/en.php is the base and the fallback.
 */
final class DemoMailbox
{
    /** Display names of the people in the demo (kept across languages). */
    public const array PEOPLE = [
        'alice@mail.test' => 'Alice Martin',
        'bob@mail.test' => 'Bob Lefèvre',
        'camille@mail.test' => 'Camille Durand',
        'admin@mail.test' => 'Admin Mailbox',
    ];

    /** The hue of each label; its name is translated. */
    public const array LABEL_HUES = ['family' => 5, 'work' => 8, 'topay' => 1];

    /** Custom folders, in order; names are translated. */
    public const array FOLDER_KEYS = ['projects', 'projects_sub', 'invoices', 'trips'];

    /** Outside senders' messages: structure only, words from the locale content. */
    public const array EXTERNAL = [
        ['id' => 'forge', 'email' => 'notifications@forge.example', 'age' => 1.2, 'folder' => 'INBOX'],
        ['id' => 'courrier', 'email' => 'newsletter@lecourrier.example', 'age' => 3, 'folder' => 'INBOX', 'html' => 'newsletter'],
        ['id' => 'rail', 'email' => 'no-reply@rail.example', 'age' => 20, 'folder' => 'trips', 'seen' => true, 'attach' => ['e-ticket.pdf']],
        ['id' => 'mobile', 'email' => 'billing@mobile.example', 'age' => 52, 'folder' => 'invoices', 'label' => 'topay', 'seen' => true, 'attach' => ['invoice-november.pdf']],
        ['id' => 'pass', 'email' => 'security@pass.example', 'age' => 30, 'folder' => 'INBOX', 'seen' => true],
        ['id' => 'carnet', 'email' => 'digest@carnet.example', 'age' => 70, 'folder' => 'INBOX', 'label' => 'work', 'seen' => true],
        ['id' => 'librairie', 'email' => 'orders@bookshop.example', 'age' => 96, 'folder' => 'INBOX', 'seen' => true, 'flagged' => true],
        ['id' => 'meteo', 'email' => 'hello@weather.example', 'age' => 120, 'folder' => 'INBOX', 'seen' => true],
        ['id' => 'banque', 'email' => 'bank@credit.example', 'age' => 200, 'folder' => 'invoices', 'seen' => true, 'attach' => ['statement-november.pdf']],
        ['id' => 'design', 'email' => 'newsletter@design.example', 'age' => 150, 'folder' => 'INBOX', 'seen' => true, 'html' => 'design'],
        ['id' => 'photos', 'email' => 'photos@cloud.example', 'age' => 260, 'folder' => 'INBOX', 'label' => 'family', 'seen' => true, 'attach' => ['memory.png']],
        ['id' => 'airline', 'email' => 'booking@airline.example', 'age' => 400, 'folder' => 'trips', 'seen' => true, 'flagged' => true, 'attach' => ['booking-lisbon.pdf']],
        ['id' => 'superoffers', 'email' => 'promo@super-offers.example', 'age' => 5, 'folder' => 'Junk'],
        ['id' => 'banksecurity', 'email' => 'support@bank-secure.example', 'age' => 28, 'folder' => 'Junk'],
        ['id' => 'oldforum', 'email' => 'info@old-forum.example', 'age' => 600, 'folder' => 'Trash', 'seen' => true],
    ];

    /** Conversations between the demo people. */
    public const array CONVERSATIONS = [
        ['id' => 'report-1', 'thread' => 'q4', 'from' => 'alice@mail.test', 'to' => ['bob@mail.test'], 'cc' => ['camille@mail.test'], 'age' => 49, 'attach' => ['report-q4.pdf', 'figures.xlsx']],
        ['id' => 'report-2', 'thread' => 'q4', 'from' => 'bob@mail.test', 'to' => ['alice@mail.test'], 'cc' => ['camille@mail.test'], 'age' => 46],
        ['id' => 'report-3', 'thread' => 'q4', 'from' => 'alice@mail.test', 'to' => ['bob@mail.test'], 'cc' => ['camille@mail.test'], 'age' => 2, 'unreadFor' => ['bob@mail.test']],
        ['id' => 'dinner', 'thread' => 'dinner', 'from' => 'camille@mail.test', 'to' => ['bob@mail.test', 'alice@mail.test'], 'age' => 6, 'unreadFor' => ['bob@mail.test', 'alice@mail.test']],
        ['id' => 'review', 'thread' => 'review', 'from' => 'bob@mail.test', 'to' => ['camille@mail.test'], 'age' => 26, 'unreadFor' => ['camille@mail.test']],
        ['id' => 'hike', 'thread' => 'photos', 'from' => 'camille@mail.test', 'to' => ['alice@mail.test'], 'age' => 75, 'attach' => ['summit.png']],
        ['id' => 'welcome', 'thread' => 'admin', 'from' => 'admin@mail.test', 'to' => ['alice@mail.test', 'bob@mail.test', 'camille@mail.test'], 'age' => 170],
    ];

    /** Drafts kept in the Drafts folder. */
    public const array DRAFTS = [
        ['id' => 'notice', 'to' => 'landlord@rent.example'],
        ['id' => 'gifts', 'to' => 'camille@mail.test'],
    ];

    /**
     * The order the demo inbox lists its twelve messages (Alice's view), with
     * the display flags the reproduction needs. One row — the quarterly report —
     * is the open conversation.
     *
     * @return list<array<string, mixed>>
     */
    public const array INBOX = [
        ['kind' => 'external', 'id' => 'forge', 'age' => 1.2, 'unread' => true],
        ['kind' => 'external', 'id' => 'courrier', 'age' => 3, 'unread' => true],
        ['kind' => 'conv', 'id' => 'dinner', 'from' => 'camille@mail.test', 'age' => 6, 'unread' => true],
        ['kind' => 'external', 'id' => 'pass', 'age' => 30],
        ['kind' => 'conv', 'id' => 'report-2', 'from' => 'bob@mail.test', 'age' => 46, 'answered' => true, 'open' => true],
        ['kind' => 'external', 'id' => 'carnet', 'age' => 70, 'label' => 'work'],
        ['kind' => 'conv', 'id' => 'hike', 'from' => 'camille@mail.test', 'age' => 75, 'attach' => true],
        ['kind' => 'external', 'id' => 'librairie', 'age' => 96, 'flagged' => true],
        ['kind' => 'external', 'id' => 'meteo', 'age' => 120],
        ['kind' => 'external', 'id' => 'design', 'age' => 150],
        ['kind' => 'conv', 'id' => 'welcome', 'from' => 'admin@mail.test', 'age' => 170],
        ['kind' => 'external', 'id' => 'photos', 'age' => 260, 'label' => 'family', 'attach' => true],
    ];

    /** Senders for the clean-up reproduction (name id, counts, size MB, age h). */
    public const array CLEANUP = [
        ['id' => 'courrier', 'messages' => 2400, 'unread' => 797, 'mb' => 12, 'age' => 20],
        ['id' => 'rail', 'messages' => 1440, 'unread' => 482, 'mb' => 7.3, 'age' => 22],
        ['id' => 'librairie', 'messages' => 960, 'unread' => 318, 'mb' => 4.8, 'age' => 20],
        ['id' => 'meteo', 'messages' => 960, 'unread' => 321, 'mb' => 4.8, 'age' => 26],
        ['id' => 'design', 'messages' => 640, 'unread' => 213, 'mb' => 3.3, 'age' => 44],
        ['id' => 'mobile', 'messages' => 480, 'unread' => 160, 'mb' => 2.4, 'age' => 70],
        ['id' => 'carnet', 'messages' => 320, 'unread' => 107, 'mb' => 1.6, 'age' => 96],
    ];

    /**
     * The translated words for a language, with English as the fallback.
     *
     * @return array<string, mixed>
     */
    public static function content(string $locale): array
    {
        static $cache = [];
        $load = static function (string $l) use (&$cache): array {
            if (!isset($cache[$l])) {
                $file = __DIR__.'/content/'.$l.'.php';
                $cache[$l] = is_file($file) ? require $file : [];
            }

            return $cache[$l];
        };
        $base = $load('en');

        return 'en' === $locale ? $base : self::deepMerge($base, $load($locale));
    }

    /**
     * @param array<string, mixed> $base
     * @param array<string, mixed> $over
     *
     * @return array<string, mixed>
     */
    private static function deepMerge(array $base, array $over): array
    {
        foreach ($over as $k => $v) {
            if (\is_array($v) && isset($base[$k]) && \is_array($base[$k])) {
                $base[$k] = self::deepMerge($base[$k], $v);
            } elseif ('' !== $v && null !== $v) {
                $base[$k] = $v;
            }
        }

        return $base;
    }

    /**
     * Label names (translated) with their hue.
     *
     * @return array<string, int> name => hue
     */
    public static function labels(string $locale): array
    {
        $names = self::content($locale)['labels'] ?? [];
        $out = [];
        foreach (self::LABEL_HUES as $key => $hue) {
            $out[$names[$key] ?? $key] = $hue;
        }

        return $out;
    }

    /**
     * Custom folders, in order, with their translated names.
     *
     * @return list<string>
     */
    public static function folders(string $locale): array
    {
        $names = self::content($locale)['folders'] ?? [];

        return array_values(array_map(static fn (string $k): string => $names[$k] ?? $k, self::FOLDER_KEYS));
    }

    /**
     * Outside-sender messages, words filled in and folders/labels resolved.
     *
     * @return list<array<string, mixed>>
     */
    public static function external(string $locale): array
    {
        $c = self::content($locale);
        $folders = $c['folders'] ?? [];
        $labels = $c['labels'] ?? [];
        $out = [];
        foreach (self::EXTERNAL as $m) {
            $t = $c['external'][$m['id']] ?? [];
            $m['from'] = [$m['email'], $t['from'] ?? $m['email']];
            $m['subject'] = $t['subject'] ?? '';
            $m['text'] = $t['text'] ?? '';
            if (isset($m['attach'])) {
                $m['attach'] = $t['attach'] ?? $m['attach'];
            }
            if (isset($m['label'])) {
                $m['label'] = $labels[$m['label']] ?? $m['label'];
            }
            $m['folder'] = $folders[$m['folder']] ?? $m['folder'];
            unset($m['email'], $m['id']);
            $out[] = $m;
        }

        return $out;
    }

    /**
     * Conversations between the demo people, words filled in.
     *
     * @return list<array<string, mixed>>
     */
    public static function conversations(string $locale): array
    {
        $c = self::content($locale);
        $out = [];
        foreach (self::CONVERSATIONS as $m) {
            $t = $c['conversations'][$m['id']] ?? [];
            $m['subject'] = $t['subject'] ?? '';
            $m['text'] = $t['text'] ?? '';
            if (isset($m['attach'])) {
                $m['attach'] = $t['attach'] ?? $m['attach'];
            }
            unset($m['id']);
            $out[] = $m;
        }

        return $out;
    }

    /**
     * Drafts, words filled in.
     *
     * @return list<array{to: string, subject: string, text: string}>
     */
    public static function drafts(string $locale): array
    {
        $c = self::content($locale);
        $out = [];
        foreach (self::DRAFTS as $d) {
            $t = $c['drafts'][$d['id']] ?? [];
            $out[] = ['to' => $d['to'], 'subject' => $t['subject'] ?? '', 'text' => $t['text'] ?? ''];
        }

        return $out;
    }

    /**
     * The compose demo draft (subject + text), translated.
     *
     * @return array{subject: string, text: string}
     */
    public static function compose(string $locale): array
    {
        $c = self::content($locale)['compose'] ?? [];

        return ['subject' => $c['subject'] ?? '', 'text' => $c['text'] ?? ''];
    }

    /**
     * The visible words of an HTML newsletter, translated.
     *
     * @return array<string, string>
     */
    public static function newsletter(string $locale, string $kind): array
    {
        return self::content($locale)['newsletter'][$kind] ?? [];
    }

    /**
     * The inbox reproduction: one row per listed message, each with the display
     * name, subject, one-line preview and the fields the template needs.
     *
     * @return list<array<string, mixed>>
     */
    public static function inbox(string $locale): array
    {
        $c = self::content($locale);
        $rows = [];
        foreach (self::INBOX as $row) {
            $t = 'external' === $row['kind']
                ? ($c['external'][$row['id']] ?? [])
                : ($c['conversations'][$row['id']] ?? []);
            $address = (string) ($row['from'] ?? '');
            $from = 'external' === $row['kind']
                ? ($t['from'] ?? '')
                : (self::PEOPLE[$address] ?? '');
            if (isset($row['label'])) {
                $row['label'] = (self::content($locale)['labels'][$row['label']] ?? $row['label']);
            }
            $rows[] = [
                'from' => $from,
                'subject' => $t['subject'] ?? '',
                'preview' => self::firstLine($t['text'] ?? ''),
                'when' => self::when($locale, (float) $row['age']),
                'initials' => self::initials($from),
                'hue' => self::hue($from),
                'unread' => $row['unread'] ?? false,
                'open' => $row['open'] ?? false,
                'answered' => $row['answered'] ?? false,
                'attach' => $row['attach'] ?? false,
                'flagged' => $row['flagged'] ?? false,
                'label' => $row['label'] ?? null,
                'label_hue' => isset($row['label']) ? self::labelHue($locale, $row['label']) : null,
                'age' => $row['age'],
            ];
        }

        return $rows;
    }

    /**
     * The open conversation in the reading pane: the quarterly-report thread,
     * Bob's note then Alice's reply.
     *
     * @return array{subject: string, messages: list<array{from: string, initials: string, hue: int, text: string, age: float}>}
     */
    public static function thread(string $locale): array
    {
        $conv = self::content($locale)['conversations'] ?? [];
        $pick = static function (string $id, string $address) use ($conv, $locale): array {
            $name = self::PEOPLE[$address] ?? '';

            $age = (float) (array_column(self::CONVERSATIONS, 'age', 'id')[$id] ?? 0);

            return [
                'from' => $name,
                'address' => $address,
                'initials' => self::initials($name),
                'hue' => self::hue($name),
                'text' => $conv[$id]['text'] ?? '',
                'age' => $age,
                'when' => self::when($locale, $age),
            ];
        };

        return [
            'subject' => $conv['report-2']['subject'] ?? '',
            'messages' => [
                $pick('report-2', 'bob@mail.test'),
                $pick('report-3', 'alice@mail.test'),
            ],
        ];
    }

    /**
     * The clean-up reproduction: a total and a by-sender table.
     *
     * @return array{total: int, mb: int, senders: list<array{from: string, initials: string, hue: int, messages: int, unread: int, mb: float, age: float}>}
     */
    public static function cleanup(string $locale): array
    {
        $c = self::content($locale)['external'] ?? [];
        $max = max(array_column(self::CLEANUP, 'messages'));
        $senders = [];
        foreach (self::CLEANUP as $s) {
            $from = $c[$s['id']]['from'] ?? $s['id'];
            $senders[] = [
                'from' => $from,
                'initials' => self::initials($from),
                'hue' => self::hue($from),
                'messages' => $s['messages'],
                'unread' => $s['unread'],
                'mb' => $s['mb'],
                'age' => $s['age'],
                'bar' => max(5, (int) (round($s['messages'] / $max * 20) * 5)),
            ];
        }

        return ['total' => 8000, 'mb' => 40, 'senders' => $senders];
    }

    private static function labelHue(string $locale, string $translated): int
    {
        foreach (self::labels($locale) as $name => $hue) {
            if ($name === $translated) {
                return $hue;
            }
        }

        return 8;
    }

    /** A localised "when" label for a message this many hours old. */
    private static function when(string $locale, float $ageHours): string
    {
        $now = new \DateTimeImmutable();
        $at = $now->modify(\sprintf('-%d minutes', (int) round($ageHours * 60)));
        $sameDay = $at->format('Y-m-d') === $now->format('Y-m-d');
        $days = (int) $now->diff($at)->format('%a');
        $pattern = $sameDay ? null : ($days < 6 ? 'EEE' : 'd MMM');
        $fmt = new \IntlDateFormatter(
            $locale,
            $sameDay ? \IntlDateFormatter::NONE : \IntlDateFormatter::NONE,
            $sameDay ? \IntlDateFormatter::SHORT : \IntlDateFormatter::NONE,
            null,
            null,
            $pattern,
        );

        return (string) $fmt->format($at);
    }

    private static function firstLine(string $text): string
    {
        $line = trim(explode("\n", trim($text))[0]);

        return mb_strlen($line) > 90 ? mb_substr($line, 0, 90).'…' : $line;
    }

    /** Up to two initials from a display name (first letters of its words). */
    private static function initials(string $name): string
    {
        $name = trim($name);
        if ('' === $name) {
            return '?';
        }
        $words = preg_split('/\s+/u', $name) ?: [$name];
        $letters = array_map(static fn (string $w): string => mb_strtoupper(mb_substr($w, 0, 1)), $words);
        $letters = \array_slice($letters, 0, 2);

        return implode('', $letters);
    }

    /** A stable hue (0-11) from a name, for the avatar colour. */
    private static function hue(string $name): int
    {
        return (int) (hexdec(substr(md5($name), 0, 4)) % 12);
    }
}
