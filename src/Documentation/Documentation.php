<?php

declare(strict_types=1);

namespace App\Documentation;

use App\Api\OpenApi;
use App\Repository\InstanceSettingsRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The documentation: Markdown files of content/docs, one folder per
 * language, with the values of this instance.
 */
final readonly class Documentation
{
    private const array MENU = [
        'Using it' => ['start', 'reading', 'writing', 'organize', 'cleanup', 'contacts', 'appearance', 'shortcuts'],
        'Your account' => ['mailboxes', 'transfer', 'apps', 'security', 'encryption', 'plans', 'data'],
        'Help' => ['troubleshooting', 'glossary'],
        'For developers' => ['api', 'guides', 'reference', 'errors', 'oauth', 'mcp', 'changelog'],
        'Running the service' => ['hosting', 'administration', 'dns', 'maintenance'],
    ];
    private const array ICONS = ['Using it' => 'lucide:book-open', 'Your account' => 'lucide:user', 'Help' => 'lucide:life-buoy', 'For developers' => 'lucide:code-xml', 'Running the service' => 'lucide:server'];

    public function __construct(
        private MarkdownPages $markdown,
        private InstanceSettingsRepository $instance,
        private TranslatorInterface $translator,
        private CacheInterface $cache,
        #[Autowire('%kernel.build_dir%')] private string $build,
    ) {
    }

    /**
     * @return list<string>
     */
    public function pages(): array
    {
        $hidden = $this->instance->current()->apiEnabled ? [] : self::MENU['For developers'];

        return array_values(array_diff(array_merge(...array_values(self::MENU)), $hidden));
    }

    /**
     * @return array<string, array<string, string>> group => page => title
     */
    public function menu(string $locale): array
    {
        $menu = [];
        $pages = $this->pages();
        foreach (self::MENU as $group => $names) {
            foreach (array_intersect($names, $pages) as $name) {
                $menu[$group][$name] = $this->page($locale, $name)->title ?? $name;
            }
        }

        return $menu;
    }

    public function page(string $locale, string $name): ?Page
    {
        if (!\in_array($name, $this->pages(), true)) {
            return null;
        }
        // Made from the description of the API, not from a file.
        if ('reference' === $name) {
            return new Page($this->translator->trans('API reference', locale: $locale), $this->translator->trans('Every operation of the API, with examples.', locale: $locale), '', []);
        }

        return $this->markdown->page('docs', $locale, $name);
    }

    public function translated(string $locale, string $name): bool
    {
        return 'reference' === $name || $this->markdown->translated('docs', $locale, $name);
    }

    public function icon(string $group): string
    {
        return self::ICONS[$group] ?? 'lucide:file';
    }

    /**
     * Sections that answer a question, best first.
     *
     * @return list<array{page: string, title: string, section: string, id: string, text: string}>
     */
    public function search(string $locale, string $query, int $limit = 12): array
    {
        $words = Search::words($query);
        if ([] === $words) {
            return [];
        }
        $index = $this->cache->get('docs_index.'.$locale.'.'.hash('xxh128', $this->build.implode('', $this->pages()).filemtime($this->markdown->directory('docs', $locale))), function () use ($locale): array {
            $sections = [];
            foreach ($this->pages() as $name) {
                foreach ('reference' === $name ? $this->operations() : $this->markdown->sections('docs', $locale, $name) as $section) {
                    $sections[] = ['page' => $name] + $section;
                }
            }

            return $sections;
        });

        return Search::find($index, $words, $limit);
    }

    /**
     * @return list<array{title: string, section: string, id: string, text: string}>
     */
    private function operations(): array
    {
        $sections = [];
        foreach (OpenApi::groups() as $group) {
            foreach ($group['operations'] as $op) {
                $sections[] = ['title' => 'API · '.$group['title'], 'section' => (string) $op['title'], 'id' => (string) $op['id'], 'text' => $op['method'].' '.$op['path'].' '.str_replace('`', '', (string) $op['description'])];
            }
        }

        return $sections;
    }
}
