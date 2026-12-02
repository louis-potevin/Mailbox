<?php

declare(strict_types=1);

namespace App\Calendar;

/**
 * Reads the first event of an iCalendar text (RFC 5545): enough to show an
 * invitation, not a calendar engine. Recurrence rules are not expanded.
 */
final class IcsParser
{
    public static function parse(string $ics, string $defaultTimezone = 'UTC', ?int $attachment = null): ?Invitation
    {
        if (\strlen($ics) > 1_000_000 || !str_contains($ics, 'BEGIN:VEVENT')) {
            return null;
        }
        // Lines folded with a space or a tab are one line.
        $lines = explode("\n", (string) preg_replace("/\r?\n[ \t]/", '', str_replace("\r\n", "\n", $ics)));
        $method = 'PUBLISH';
        $event = null;
        foreach ($lines as $line) {
            $line = rtrim($line, "\r");
            if (null === $event) {
                if (str_starts_with($line, 'METHOD:')) {
                    $method = strtoupper(trim(substr($line, 7)));
                } elseif ('BEGIN:VEVENT' === $line) {
                    $event = [];
                }
                continue;
            }
            if ('END:VEVENT' === $line) {
                break;
            }
            if (1 !== preg_match('/^([A-Za-z-]+)((?:;[^:]*)?):(.*)$/', $line, $m)) {
                continue;
            }
            $name = strtoupper($m[1]);
            $params = [];
            foreach (array_filter(explode(';', $m[2])) as $param) {
                [$key, $value] = array_pad(explode('=', $param, 2), 2, '');
                $params[strtoupper($key)] = trim($value, '"');
            }
            // Components nested in the event (alarms) have their own fields: the first wins.
            $event[$name] ??= ['value' => $m[3], 'params' => $params];
        }
        if (null === $event || !isset($event['DTSTART'])) {
            return null;
        }
        $start = self::date($event['DTSTART'], $defaultTimezone);
        if (null === $start) {
            return null;
        }
        $end = isset($event['DTEND']) ? self::date($event['DTEND'], $defaultTimezone) : null;
        if (null === $end && isset($event['DURATION'])) {
            try {
                $end = $start[0]->add(new \DateInterval(ltrim($event['DURATION']['value'], '+')));
            } catch (\Exception) {
            }
        } else {
            $end = $end[0] ?? null;
        }
        $organizer = $event['ORGANIZER'] ?? null;

        return new Invitation(
            title: self::text($event['SUMMARY']['value'] ?? ''),
            start: $start[0],
            end: $end,
            allDay: $start[1],
            location: self::text($event['LOCATION']['value'] ?? ''),
            organizer: self::address(null === $organizer ? '' : (string) preg_replace('/^mailto:/i', '', trim($organizer['value']))),
            organizerName: self::text($organizer['params']['CN'] ?? ''),
            method: 1 === preg_match('/^[A-Z-]{1,20}$/', $method) ? $method : 'PUBLISH',
            uid: mb_substr(trim($event['UID']['value'] ?? ''), 0, 255),
            sequence: (int) ($event['SEQUENCE']['value'] ?? 0),
            attachment: $attachment,
        );
    }

    /**
     * @param array{value: string, params: array<string, string>} $field
     *
     * @return array{\DateTimeImmutable, bool}|null the moment, and whether it is a whole day
     */
    private static function date(array $field, string $defaultTimezone): ?array
    {
        $value = trim($field['value']);
        try {
            if (1 === preg_match('/^(\d{8})$/', $value) || 'DATE' === ($field['params']['VALUE'] ?? '')) {
                $day = \DateTimeImmutable::createFromFormat('!Ymd', substr($value, 0, 8), new \DateTimeZone($defaultTimezone));

                return false === $day ? null : [$day, true];
            }
            if (1 !== preg_match('/^(\d{8}T\d{6})(Z?)$/', $value, $m)) {
                return null;
            }
            $zone = 'Z' === $m[2] ? 'UTC' : ($field['params']['TZID'] ?? $defaultTimezone);
            try {
                $tz = new \DateTimeZone($zone);
            } catch (\Exception) {
                // Outlook names ("Romance Standard Time") are not known here.
                $tz = new \DateTimeZone(self::windowsZone($zone) ?? $defaultTimezone);
            }
            $moment = \DateTimeImmutable::createFromFormat('Ymd\THis', $m[1], $tz);

            return false === $moment ? null : [$moment, false];
        } catch (\Exception) {
            return null;
        }
    }

    private static function text(string $value): string
    {
        $text = strtr($value, ['\\n' => "\n", '\\N' => "\n", '\\,' => ',', '\;' => ';', '\\\\' => '\\']);

        return mb_substr(trim((string) preg_replace('/[\x00-\x08\x0B-\x1F\x7F]+/', '', $text)), 0, 300);
    }

    private static function windowsZone(string $name): ?string
    {
        return [
            'Romance Standard Time' => 'Europe/Paris', 'W. Europe Standard Time' => 'Europe/Berlin', 'GMT Standard Time' => 'Europe/London',
            'Central Europe Standard Time' => 'Europe/Budapest', 'Central European Standard Time' => 'Europe/Warsaw', 'E. Europe Standard Time' => 'Europe/Chisinau',
            'FLE Standard Time' => 'Europe/Kiev', 'Eastern Standard Time' => 'America/New_York', 'Central Standard Time' => 'America/Chicago',
            'Mountain Standard Time' => 'America/Denver', 'Pacific Standard Time' => 'America/Los_Angeles', 'Tokyo Standard Time' => 'Asia/Tokyo',
            'China Standard Time' => 'Asia/Shanghai', 'India Standard Time' => 'Asia/Kolkata', 'AUS Eastern Standard Time' => 'Australia/Sydney', 'UTC' => 'UTC',
        ][$name] ?? null;
    }

    /** The organiser's address, only when it is one: answers are sent to it. */
    private static function address(string $value): string
    {
        $value = rawurldecode($value);

        return \strlen($value) <= 254 && false !== filter_var($value, \FILTER_VALIDATE_EMAIL) ? $value : '';
    }
}
