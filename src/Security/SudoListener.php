<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[AsEventListener]
final readonly class SudoListener
{
    public function __construct(
        private Sudo $sudo,
        private UrlGeneratorInterface $urls,
    ) {
    }

    public function __invoke(ControllerEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || [] === $event->getAttributes(RequiresSudo::class) || $this->sudo->isGranted($request)) {
            return;
        }
        // A form sent too late is not replayed: its page opens again.
        $back = $request->isMethodSafe() ? $request->getRequestUri() : $this->urls->generate('app_settings_security');
        $url = $this->urls->generate('app_sudo', ['back' => $back]);
        $event->setController(static fn (): RedirectResponse => new RedirectResponse($url, 303));
    }
}
