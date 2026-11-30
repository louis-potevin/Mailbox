<?php

declare(strict_types=1);

namespace App\Http;

use App\Repository\InstanceSettingsRepository;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;

/** Search engines may list the public pages, if the instance wants; never the rest. */
#[AsEventListener]
final readonly class IndexingListener
{
    private const array PUBLIC = ['app_home', 'app_root', 'app_docs', 'app_docs_locale', 'app_help', 'app_help_locale', 'app_legal', 'app_legal_locale', 'app_pricing', 'app_pricing_locale', 'app_robots', 'app_sitemap', 'app_llms', 'app_theme_css'];

    public function __construct(private InstanceSettingsRepository $instance)
    {
    }

    public function __invoke(ResponseEvent $event): void
    {
        if ($event->isMainRequest() && (!\in_array($event->getRequest()->attributes->getString('_route'), self::PUBLIC, true) || !$this->instance->current()->indexable)) {
            $event->getResponse()->headers->set('X-Robots-Tag', 'noindex');
        }
    }
}
