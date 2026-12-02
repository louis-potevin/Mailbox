<?php

declare(strict_types=1);

namespace App\Documentation;

use App\Api\PublicUrl;
use App\Entity\Plan;
use App\Repository\InstanceSettingsRepository;
use App\Repository\PlanRepository;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\FrontMatter\FrontMatterExtension;
use League\CommonMark\Extension\FrontMatter\Output\RenderedContentWithFrontMatter;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;

/** Pages written in Markdown, one folder per language, with the values of this instance. */
final readonly class MarkdownPages
{
    public function __construct(
        private PublicUrl $url,
        private InstanceSettingsRepository $instance,
        private CacheInterface $cache,
        private PlanRepository $plans,
        #[Autowire('%kernel.project_dir%/content')] private string $root,
        #[Autowire(param: 'mailbox.domain')] private string $domain,
        #[Autowire(param: 'mailbox.hostname')] private string $hostname,
        #[Autowire(env: 'int:MAILBOX_DELETION_DAYS')] private int $days,
    ) {
    }

    public function directory(string $kind, string $locale): string
    {
        $directory = $this->root.'/'.$kind.'/'.$locale;

        return \in_array($locale, \App\Locale\Locales::CODES, true) && is_dir($directory) ? $directory : $this->root.'/'.$kind.'/en';
    }

    /** Whether the page exists in this language, rather than shown in English. */
    public function translated(string $kind, string $locale, string $name): bool
    {
        return 'en' === $locale || (1 === preg_match('/^[a-z]+$/', $name) && \in_array($locale, \App\Locale\Locales::CODES, true) && is_file($this->root.'/'.$kind.'/'.$locale.'/'.$name.'.md'));
    }

    public function page(string $kind, string $locale, string $name): ?Page
    {
        $source = $this->source($kind, $locale, $name);

        // The source carries the values of the instance: a change is seen.
        return null === $source ? null : $this->cache->get('page.'.$kind.'.'.hash('xxh128', $source), static fn (): Page => self::render($kind, $name, $source));
    }

    private static function render(string $kind, string $name, string $source): Page
    {
        $environment = new Environment([
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'renderer' => ['soft_break' => 'legal' === $kind ? "<br>\n" : "\n"],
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

    /**
     * The page cut at its headings, as text, to be searched.
     *
     * @return list<array{title: string, section: string, id: string, text: string}>
     */
    public function sections(string $kind, string $locale, string $name): array
    {
        $page = $this->page($kind, $locale, $name);
        if (null === $page) {
            return [];
        }
        $sections = [];
        foreach (preg_split('#(?=<h2[ >])#', $page->html) ?: [] as $part) {
            $id = 1 === preg_match('#^<h2[^>]*id="([^"]+)"#', $part, $m) ? $m[1] : '';
            $heading = '' !== $id && 1 === preg_match('#^<h2[^>]*>(.*?)<a #s', $part, $h) ? html_entity_decode(strip_tags($h[1]), \ENT_QUOTES | \ENT_HTML5) : '';
            $body = (string) preg_replace('#^<h[12].*?</h[12]>#s', '', $part);
            $text = trim((string) preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(str_replace(['</td>', '</th>', '</li>', '</p>'], ' ', $body)), \ENT_QUOTES | \ENT_HTML5)));
            $sections[] = ['title' => $page->title, 'section' => $heading, 'id' => $id, 'text' => '' === $id ? $page->description.' '.$text : $text];
        }

        return $sections;
    }

    private function source(string $kind, string $locale, string $name): ?string
    {
        // A page not written in this language yet is shown in English.
        $file = $this->directory($kind, $locale).'/'.$name.'.md';
        $source = 1 === preg_match('/^[a-z]+$/', $name) ? @file_get_contents(is_file($file) ? $file : $this->root.'/'.$kind.'/en/'.$name.'.md') : false;
        if (false === $source) {
            return null;
        }
        $s = $this->instance->current();
        $number = static fn (int $n): string => number_format($n, 0, '', 'fr' === $locale ? "\u{202f}" : ',');
        // What the administrator wrote is text, never Markdown.
        $text = static fn (string $value): string => '' === trim($value) ? ('fr' === $locale ? '**[à compléter]**' : '**[to be completed]**') : (string) preg_replace('/([\\\\`*_{}\[\]<>#|!])/', '\\\\$1', trim((string) preg_replace('/\s+/', ' ', $value)));

        return strtr($source, [
            '{base}' => $this->url->base(), '{api}' => $this->url->api(), '{mcp}' => $this->url->mcp(), '{domain}' => $this->domain, '{host}' => 'legal' === $kind ? $text($s->hostingProvider) : $this->hostname, '{days}' => (string) $this->days,
            '{minute}' => $number($s->apiPerMinute), '{minute_raw}' => (string) $s->apiPerMinute, '{rates}' => $this->rates($locale),
            '{operator}' => $text($s->operatorName), '{status}' => $text($s->operatorStatus), '{address}' => $text($s->operatorAddress), '{phone}' => $text($s->operatorPhone), '{director}' => $text($s->publicationDirector),
            '{mediator}' => $text($s->mediator), '{law}' => $text($s->governingLaw), '{support}' => $text($s->supportAddress), '{name}' => $text($s->name),
        ]);
    }

    /** The limits of the API, plan by plan, as a table. */
    private function rates(string $locale): string
    {
        $s = $this->instance->current();
        $fr = 'fr' === $locale;
        $number = static fn (int $n): string => number_format($n, 0, '', $fr ? "\u{202f}" : ',');
        $rows = $s->plansEnabled ? array_map(static fn (Plan $p): array => [$p->name, $p->apiPerHour, $p->apiPerDay, $p->apiPerMonth], array_filter($this->plans->offered(), static fn (Plan $p): bool => $p->api)) : [[$fr ? 'Chaque compte' : 'Each account', $s->apiPerHour, $s->apiPerDay, $s->apiPerMonth]];
        $text = $fr ? "| Offre | Par heure | Par jour | Par mois |\n| --- | --- | --- | --- |\n" : "| Plan | Per hour | Per day | Per month |\n| --- | --- | --- | --- |\n";
        foreach ($rows as [$name, $hour, $day, $month]) {
            $text .= '| '.preg_replace('/[|\\\\`*_\[\]<>\n]/', '', $name).' | '.$number($hour).' | '.$number($day).' | '.$number($month)." |\n";
        }

        return $text;
    }
}
