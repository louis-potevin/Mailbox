<?php

declare(strict_types=1);

namespace App\News;

use App\Repository\InstanceSettingsRepository;
use App\Repository\NoteRepository;
use App\Repository\UserSettingsRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Yaml\Yaml;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

/** Release notes: those of the software (content/news.yaml) and those of this instance. */
final readonly class News
{
    private const string CACHE = 'news.';

    public function __construct(
        private NoteRepository $notes,
        private InstanceSettingsRepository $instance,
        private UserSettingsRepository $settings,
        private CacheInterface $cache,
        #[Autowire('%kernel.project_dir%/content/news.yaml')] private string $file,
        #[Autowire('%kernel.build_dir%')] private string $build,
    ) {
    }

    /**
     * @return array<string, list<array{kind: string, title: string, text: string}>> date => notes, newest first
     */
    public function all(string $locale): array
    {
        $locale = \in_array($locale, \App\Locale\Locales::CODES, true) ? $locale : 'en';

        return $this->cache->get($this->key($locale), function (ItemInterface $item) use ($locale): array {
            $item->expiresAfter(600);
            $days = [];
            // An announcement waits for its day.
            $today = new \DateTimeImmutable('today')->format('Y-m-d');
            foreach ($this->notes->newestFirst() as $note) {
                $title = 'fr' === $locale ? $note->titleFr : ($note->titleEn ?: $note->titleFr);
                $text = 'fr' === $locale ? $note->textFr : ($note->textEn ?: $note->textFr);
                $days[$note->date->format('Y-m-d')][] = ['kind' => $note->kind, 'title' => $title, 'text' => $text];
            }
            if ($this->instance->current()->productNews) {
                foreach ((array) Yaml::parseFile($this->file) as $date => $notes) {
                    foreach ((array) $notes as $note) {
                        // A note not translated yet is shown in English.
                        $words = (array) ($note[$locale] ?? $note['en']);
                        $days[(string) $date][] = ['kind' => (string) $note['kind'], 'title' => (string) $words[0], 'text' => (string) $words[1]];
                    }
                }
            }
            $days = array_filter($days, static fn (string $date): bool => $date <= $today, \ARRAY_FILTER_USE_KEY);
            krsort($days);

            return $days;
        });
    }

    public function isUnread(string $address): bool
    {
        return $this->latest() > $this->settings->forAddress($address)->newsSeen;
    }

    public function markSeen(string $address): void
    {
        $latest = $this->latest();
        $settings = $this->settings->forAddress($address);
        if ($latest > $settings->newsSeen) {
            $settings->newsSeen = $latest;
            $this->settings->save($settings);
        }
    }

    /** The last day, and how many notes it has: one more the same day is new. */
    private function latest(): string
    {
        $days = $this->all('en');
        $day = array_key_first($days);

        return null === $day ? '' : \sprintf('%s.%03d', $day, \count($days[$day]));
    }

    public function changed(): void
    {
        $this->cache->delete($this->key('fr'));
        $this->cache->delete($this->key('en'));
    }

    private function key(string $locale): string
    {
        return self::CACHE.$locale.'.'.(int) @filemtime($this->file).'.'.hash('xxh32', $this->build);
    }
}
