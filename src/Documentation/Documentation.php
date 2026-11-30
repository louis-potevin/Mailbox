<?php

declare(strict_types=1);

namespace App\Documentation;

use App\Api\PublicUrl;
use App\Repository\InstanceSettingsRepository;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\FrontMatter\FrontMatterExtension;
use League\CommonMark\Extension\FrontMatter\Output\RenderedContentWithFrontMatter;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The documentation: Markdown files of content/docs, one folder per
 * language, with the values of this instance.
 */
final readonly class Documentation
{
    private const array MENU = ['Using it' => ['start', 'cleanup', 'apps', 'security'], 'For developers' => ['api', 'reference', 'errors', 'oauth', 'mcp']];

    public function __construct(
        private PublicUrl $url,
        private InstanceSettingsRepository $instance,
        private TranslatorInterface $translator,
        #[Autowire('%kernel.project_dir%/content/docs')] private string $directory,
        #[Autowire(param: 'mailbox.domain')] private string $domain,
        #[Autowire(param: 'mailbox.hostname')] private string $hostname,
        #[Autowire(env: 'int:MAILBOX_DELETION_DAYS')] private int $days,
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
        $source = @file_get_contents($this->directory.'/'.('fr' === $locale ? 'fr' : 'en').'/'.$name.'.md');
        if (false === $source) {
            return null;
        }
        $settings = $this->instance->current();
        $number = static fn (int $n): string => number_format($n, 0, '', 'fr' === $locale ? "\u{202f}" : ',');
        $source = strtr($source, [
            '{base}' => $this->url->base(), '{api}' => $this->url->api(), '{mcp}' => $this->url->mcp(), '{domain}' => $this->domain, '{host}' => $this->hostname, '{days}' => (string) $this->days,
            '{minute}' => $number($settings->apiPerMinute), '{day}' => $number($settings->apiPerDay), '{minute_raw}' => (string) $settings->apiPerMinute, '{day_raw}' => (string) $settings->apiPerDay,
        ]);
        $environment = new Environment([
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'heading_permalink' => ['symbol' => '#', 'insert' => 'after', 'id_prefix' => '', 'fragment_prefix' => '', 'apply_id_to_heading' => true, 'min_heading_level' => 2, 'aria_hidden' => true],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new FrontMatterExtension());
        $environment->addExtension(new TableExtension());
        $environment->addExtension(new HeadingPermalinkExtension());
        $rendered = new MarkdownConverter($environment)->convert($source);
        $matter = $rendered instanceof RenderedContentWithFrontMatter ? (array) $rendered->getFrontMatter() : [];
        // Long lines scroll: with the keyboard too.
        $html = str_replace('<pre>', '<pre tabindex="0">', $rendered->getContent());
        preg_match_all('#<h2[^>]*id="([^"]+)"[^>]*>(.*?)<a #s', $html, $m, \PREG_SET_ORDER);

        return new Page((string) ($matter['title'] ?? $name), (string) ($matter['description'] ?? ''), $html, array_map(static fn (array $h): array => ['id' => $h[1], 'title' => html_entity_decode(strip_tags($h[2]), \ENT_QUOTES | \ENT_HTML5)], $m));
    }
}
