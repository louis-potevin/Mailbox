<?php

declare(strict_types=1);

namespace App\Seasonal;

use App\Entity\Notification;
use App\Entity\SiteEvent;

/**
 * What the administration sends for an event, checked here whatever the page
 * allowed: a known decoration, real days in order, short words, a safe link.
 */
final class EventForm
{
    public const int LONGEST = 120;

    /**
     * @param array<string, mixed> $fields as posted
     *
     * @return array<string, string> errors by field; none: the event is changed
     *
     * @throws \InvalidArgumentException for a decoration that does not exist
     */
    public static function apply(SiteEvent $event, array $fields): array
    {
        $text = static fn (string $name): string => \is_string($fields[$name] ?? null) ? trim($fields[$name]) : '';
        $theme = $text('theme');
        if (!\in_array($theme, Seasons::THEMES, true)) {
            throw new \InvalidArgumentException('Unknown decoration.');
        }
        $errors = [];
        [$title, $body, $link, $label] = [$text('title'), $text('text'), $text('link'), $text('link_label')];
        if (mb_strlen($title) > SiteEvent::TITLE_MAX) {
            $errors['title'] = 'The title can have at most 80 characters.';
        }
        if (mb_strlen($body) > SiteEvent::TEXT_MAX) {
            $errors['text'] = 'The text can have at most 240 characters.';
        }
        if (mb_strlen($label) > 40) {
            $errors['link_label'] = 'The text of the button can have at most 40 characters.';
        }
        if ('' !== $link && '' === Notification::safeLink($link)) {
            $errors['link'] = 'The link must be a page of this site (starting with /) or an https address.';
        }
        [$starts, $ends] = [self::day($text('starts')), self::day($text('ends'))];
        if (null === $starts || null === $ends) {
            $errors['days'] = 'Enter the first and the last day.';
        } elseif ($ends < $starts) {
            $errors['days'] = 'The last day comes before the first.';
        } elseif ($starts->diff($ends)->days > self::LONGEST) {
            $errors['days'] = 'An event lasts at most 120 days.';
        }
        [$event->theme, $event->title, $event->text, $event->link, $event->linkLabel] = [$theme, $title, $body, $link, $label];
        if (null !== $starts && null !== $ends && !isset($errors['days'])) {
            [$event->starts, $event->ends] = [$starts, $ends];
        }

        return $errors;
    }

    private static function day(string $value): ?\DateTimeImmutable
    {
        $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return false !== $day && $day->format('Y-m-d') === $value ? $day : null;
    }
}
