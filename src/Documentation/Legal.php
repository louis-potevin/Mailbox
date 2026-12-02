<?php

declare(strict_types=1);

namespace App\Documentation;

use App\Repository\InstanceSettingsRepository;

/** Legal pages: who runs the service, the rules, the data. */
final readonly class Legal
{
    /** Of the terms of use, recorded with each acceptance. */
    public const string VERSION = '2026-11-30';

    private const array PAGES = ['notice', 'terms', 'sale', 'privacy', 'cookies', 'acceptable', 'dpa', 'accessibility'];

    public function __construct(
        private MarkdownPages $markdown,
        private InstanceSettingsRepository $instance,
    ) {
    }

    /**
     * @return array<string, string> page => title
     */
    public function menu(string $locale): array
    {
        $menu = [];
        foreach (self::PAGES as $name) {
            // Nothing is sold without plans.
            if ('sale' === $name && !$this->instance->current()->plansEnabled) {
                continue;
            }
            $menu[$name] = $this->markdown->page('legal', $locale, $name)->title ?? $name;
        }

        return $menu;
    }

    public function translated(string $locale, string $name): bool
    {
        return $this->markdown->translated('legal', $locale, $name);
    }

    public function page(string $locale, string $name): ?Page
    {
        return \in_array($name, self::PAGES, true) ? $this->markdown->page('legal', $locale, $name) : null;
    }

    /**
     * @return list<string>
     */
    public static function pages(): array
    {
        return self::PAGES;
    }
}
