<?php

declare(strict_types=1);

namespace App\Calendar;

use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The answer to an invitation (iTIP REPLY, RFC 5546): a short message for the
 * organiser, and the part their calendar reads to update the guest list.
 */
final readonly class InvitationReply
{
    /** Answer => participation status, and the keyword kept on the message. */
    public const array ANSWERS = [
        'yes' => ['ACCEPTED', '$rsvp_yes', 'Accepted: {title}', '{name} accepted.'],
        'maybe' => ['TENTATIVE', '$rsvp_maybe', 'Maybe: {title}', '{name} may come.'],
        'no' => ['DECLINED', '$rsvp_no', 'Declined: {title}', '{name} declined.'],
    ];

    public function __construct(
        private TranslatorInterface $translator,
    ) {
    }

    public function build(Invitation $event, string $answer, string $attendee, string $name): Email
    {
        [$status, , $subject, $text] = self::ANSWERS[$answer] ?? throw new \InvalidArgumentException('Unknown answer.');
        $who = '' !== $name ? $name : $attendee;
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $lines = [
            'BEGIN:VCALENDAR',
            'PRODID:-//Mailbox//Invitations//EN',
            'VERSION:2.0',
            'METHOD:REPLY',
            'BEGIN:VEVENT',
            'UID:'.self::escape($event->uid),
            'SEQUENCE:'.$event->sequence,
            'DTSTAMP:'.$now->format('Ymd\THis\Z'),
            $event->allDay ? 'DTSTART;VALUE=DATE:'.$event->start->format('Ymd') : 'DTSTART:'.$event->start->setTimezone(new \DateTimeZone('UTC'))->format('Ymd\THis\Z'),
            'ORGANIZER:mailto:'.$event->organizer,
            'ATTENDEE;PARTSTAT='.$status.('' !== $name ? ';CN="'.str_replace('"', '', $name).'"' : '').':mailto:'.$attendee,
            'SUMMARY:'.self::escape($event->title),
            'END:VEVENT',
            'END:VCALENDAR',
        ];
        $ics = implode("\r\n", array_map(self::fold(...), $lines))."\r\n";

        return new Email()
            ->to(new Address($event->organizer, $event->organizerName))
            ->subject($this->translator->trans($subject, ['title' => $event->title]))
            ->text($this->translator->trans($text, ['name' => $who])."\n")
            ->attach($ics, 'reply.ics', 'text/calendar; method=REPLY; charset=UTF-8');
    }

    private static function escape(string $value): string
    {
        return strtr($value, ['\\' => '\\\\', ';' => '\;', ',' => '\\,', "\n" => '\\n', "\r" => '']);
    }

    /** Lines of at most 75 octets, continued with a space. */
    private static function fold(string $line): string
    {
        $out = '';
        while (\strlen($line) > 75) {
            $cut = 75;
            // Not inside a UTF-8 character.
            while ($cut > 0 && (\ord($line[$cut]) & 0xC0) === 0x80) {
                --$cut;
            }
            $out .= substr($line, 0, $cut)."\r\n ";
            $line = substr($line, $cut);
        }

        return $out.$line;
    }
}
