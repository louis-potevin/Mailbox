<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\SiteEventRepository;
use App\Seasonal\Seasons;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A special event (Christmas, Halloween, Black Friday…): between its two days
 * the site and the mailbox wear its decoration and show its banner.
 */
#[ORM\Entity(repositoryClass: SiteEventRepository::class)]
#[ORM\Index(name: 'site_event_days', columns: ['starts', 'ends'])]
class SiteEvent
{
    public const int TITLE_MAX = 80;
    public const int TEXT_MAX = 240;

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    /** One of Seasons::THEMES: the decoration. */
    #[ORM\Column(length: 20)]
    public string $theme = 'christmas';

    /** Written by the administration and shown as it is; empty: the usual words of the theme, translated. */
    #[ORM\Column(length: 80)]
    public string $title = '';

    #[ORM\Column(length: 240)]
    public string $text = '';

    /** A page of this site or an https address (Notification::safeLink). */
    #[ORM\Column(length: 500)]
    public string $link = '';

    #[ORM\Column(length: 40)]
    public string $linkLabel = '';

    /** First and last day, both included. */
    /**
     * The language the title, text and button were written in: readers of
     * another language get the usual words of the event in theirs instead.
     */
    #[ORM\Column(length: 8, options: ['default' => ''])]
    public string $locale = '';

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    public \DateTimeImmutable $starts;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    public \DateTimeImmutable $ends;

    public function __construct(string $theme = 'christmas', ?\DateTimeImmutable $today = null)
    {
        $this->theme = \in_array($theme, Seasons::THEMES, true) ? $theme : 'christmas';
        [$this->starts, $this->ends] = Seasons::days($this->theme, $today ?? new \DateTimeImmutable());
    }

    public function isOn(\DateTimeImmutable $now): bool
    {
        $today = $now->format('Y-m-d');

        return $this->starts->format('Y-m-d') <= $today && $today <= $this->ends->format('Y-m-d');
    }

    /** What makes a banner closed once stay closed, until the event is changed. */
    public function key(): string
    {
        return substr(hash('sha256', implode('|', [$this->id, $this->theme, $this->title, $this->text, $this->starts->format('Ymd')])), 0, 12);
    }
}
