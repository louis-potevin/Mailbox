<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/** Messages locked by a password reset: first, unlock them. */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 3)]
final readonly class LockedListener
{
    private const string ALLOWED = '/^(app_(unlock|logout|locale|color_mode|theme_css|themes_css|manifest|root|home|help|docs|legal|pricing|sudo|change_password|news)|2fa)/';

    public function __construct(
        private Security $security,
        private UrlGeneratorInterface $urls,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || !$request->hasPreviousSession() || true !== $request->getSession()->get(MailKey::LOCKED)
            || 1 === preg_match(self::ALLOWED, $request->attributes->getString('_route')) || !$this->security->isGranted('ROLE_USER')) {
            return;
        }
        $event->setResponse(new RedirectResponse($this->urls->generate('app_unlock')));
    }
}
