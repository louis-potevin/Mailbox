<?php

declare(strict_types=1);

namespace App\Twig;

use App\Entity\Notification;
use App\Entity\SiteEvent;
use App\Repository\SiteEventRepository;
use App\Seasonal\Seasons;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Service\ResetInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Attribute\AsTwigFunction;

/**
 * The special event of today, as templates need it: its decoration (unless
 * the person turned decorations off), and its banner (unless closed).
 */
final class SiteEventExtension implements ResetInterface
{
    /** Name of the cookie that remembers a closed banner. */
    public const string CLOSED = 'mb_event_closed';
    /** Session key of the decoration an administrator is trying. */
    public const string PREVIEW = 'event_preview';

    /** @var array{theme: string, title: string, text: string, link: string, label: string, key: string, closed: bool, preview: bool}|false|null */
    private array|false|null $current = null;

    public function __construct(
        private readonly SiteEventRepository $events,
        private readonly Security $security,
        private readonly RequestStack $requests,
        private readonly AppearanceExtension $appearance,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function reset(): void
    {
        $this->current = null;
    }

    /**
     * @return array{theme: string, title: string, text: string, link: string, label: string, key: string, closed: bool, preview: bool}|null
     */
    #[AsTwigFunction('site_event')]
    public function current(): ?array
    {
        if (null === $this->current) {
            $this->current = $this->find() ?? false;
        }

        return false === $this->current ? null : $this->current;
    }

    /** @return array{theme: string, title: string, text: string, link: string, label: string, key: string, closed: bool, preview: bool}|null */
    private function find(): ?array
    {
        $request = $this->requests->getMainRequest();
        $preview = null;
        if (null !== $request && $request->hasSession() && $this->security->isGranted('ROLE_ADMIN')) {
            $theme = $request->getSession()->get(self::PREVIEW);
            $preview = \is_string($theme) && \in_array($theme, Seasons::THEMES, true) ? new SiteEvent($theme) : null;
        }
        if (null === $preview && null !== $this->security->getUser() && !$this->appearance->settings()->seasonalDecor) {
            return null;
        }
        $event = $preview ?? $this->events->current(new \DateTimeImmutable());
        if (null === $event) {
            return null;
        }
        $key = $event->key();
        $link = Notification::safeLink($event->link);
        // Words written for one language are not shown to readers of another.
        $own = '' === $event->locale || null === $request || $event->locale === $request->getLocale();

        return [
            'theme' => $event->theme,
            'title' => $own && '' !== $event->title ? $event->title : $this->translator->trans(Seasons::TITLES[$event->theme] ?? ''),
            'text' => $own ? $event->text : '',
            'link' => $link,
            'label' => $own && '' !== $event->linkLabel ? $event->linkLabel : ('' === $link ? '' : $this->translator->trans('Learn more')),
            'key' => $key,
            'closed' => null === $preview && $key === $request?->cookies->getString(self::CLOSED),
            'preview' => null !== $preview,
        ];
    }
}
