<?php

declare(strict_types=1);

namespace App\Beta;

/** Invisible images a sender hides in a message to learn when it is opened. */
final class TrackerCheck
{
    private const int MAX = 6;

    /** Hosts known for open-tracking pixels; matched as a suffix of the image host. */
    private const array KNOWN = [
        'list-manage.com', 'mailchimp.com', 'mcusercontent.com', 'sendgrid.net',
        'sparkpostmail.com', 'mailgun.org', 'sendinblue.com', 'sib.com', 'brevo.com',
        'hubspotemail.net', 'hubspot.com', 'hs-analytics.net', 'mandrillapp.com',
        'constantcontact.com', 'rs6.net', 'klaviyomail.com', 'klaviyo.com',
        'intercom-mail.com', 'intercom.io', 'customeriomail.com', 'customer.io',
        'mailtrack.io', 'bananatag.com', 'yesware.com', 'streak.com', 'getnotify.com',
        'mixpanel.com', 'omnisend.com', 'convertkit-mail.com', 'sendpulse.com',
    ];

    /**
     * Hosts of the tracking images found in the message, most once each.
     *
     * @return list<string>
     */
    public static function trackers(string $html): array
    {
        if (!str_contains($html, '<img')) {
            return [];
        }
        $document = \Dom\HTMLDocument::createFromString('<!doctype html><body>'.$html, \LIBXML_NOERROR, 'UTF-8');
        $found = [];
        foreach ($document->getElementsByTagName('img') as $img) {
            $host = self::host((string) $img->getAttribute('src'));
            if (null === $host) {
                continue;
            }
            if (self::known($host) || self::invisible($img)) {
                $found[$host] = true;
            }
            if (\count($found) >= self::MAX) {
                break;
            }
        }

        return array_keys($found);
    }

    private static function host(string $url): ?string
    {
        if (1 !== preg_match('#^https?://#i', $url)) {
            return null;
        }
        $host = parse_url($url, \PHP_URL_HOST);
        if (!\is_string($host) || '' === $host) {
            return null;
        }
        $host = mb_strtolower(rtrim($host, '.'));
        $ascii = idn_to_ascii($host);

        return (string) preg_replace('/^www\./', '', false === $ascii ? $host : $ascii);
    }

    private static function known(string $host): bool
    {
        foreach (self::KNOWN as $tracker) {
            if ($host === $tracker || str_ends_with($host, '.'.$tracker)) {
                return true;
            }
        }

        return false;
    }

    /** A pixel meant not to be seen: tiny, or hidden by style. */
    private static function invisible(\Dom\Element $img): bool
    {
        foreach (['width', 'height'] as $side) {
            $value = trim((string) $img->getAttribute($side));
            if ('' !== $value && preg_match('/^\d+/', $value, $m) && (int) $m[0] <= 2) {
                return true;
            }
        }
        $style = mb_strtolower((string) $img->getAttribute('style'));

        return 1 === preg_match('/(?:width|height)\s*:\s*[012](?:\.\d+)?\s*px/', $style)
            || str_contains($style, 'display:none')
            || str_contains($style, 'display: none')
            || str_contains($style, 'visibility:hidden')
            || str_contains($style, 'visibility: hidden');
    }
}
