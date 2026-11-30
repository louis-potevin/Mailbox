<?php

declare(strict_types=1);

namespace App\Locale;

use App\Repository\UserSettingsRepository;
use App\Security\MailUser;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Translation\LocaleSwitcher;

/**
 * Language of a request: the user's choice, else the one chosen on the
 * sign-in page (cookie), else the browser's. Runs after the firewall, which
 * says who the user is.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 6)]
final readonly class LocaleListener
{
    public const array LOCALES = ['en', 'fr'];
    public const string COOKIE = 'mailbox_locale';

    public function __construct(
        private Security $security,
        private UserSettingsRepository $settings,
        private LocaleSwitcher $switcher,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }
        $request = $event->getRequest();
        $user = $this->security->getUser();
        $choice = $user instanceof MailUser ? $this->settings->forAddress($user->getAddress())->language : 'auto';
        // Public pages have an address per language (/fr/docs).
        $path = $request->attributes->getString('_locale');
        if (\in_array($path, self::LOCALES, true)) {
            $choice = $path;
        }
        if ('auto' === $choice) {
            $choice = (string) $request->cookies->get(self::COOKIE, '');
        }
        $locale = \in_array($choice, self::LOCALES, true) ? $choice : (string) $request->getPreferredLanguage(self::LOCALES);
        $request->setLocale($locale);
        $this->switcher->setLocale($locale);
    }
}
