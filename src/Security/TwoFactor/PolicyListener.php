<?php

declare(strict_types=1);

namespace App\Security\TwoFactor;

use App\Repository\InstanceSettingsRepository;
use App\Security\MailUser;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * When the instance requires a second step, an account without one only
 * reaches the page to set it up.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 4)]
final readonly class PolicyListener
{
    private const array ALLOWED = ['app_settings_security', 'app_sudo', 'app_logout', 'app_locale', 'app_theme_css', 'app_themes_css', 'app_manifest', 'app_settings_password', 'app_home', 'app_root', 'app_live'];

    public function __construct(
        private Security $security,
        private InstanceSettingsRepository $instance,
        private UrlGeneratorInterface $urls,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        $route = $request->attributes->getString('_route');
        if (!$event->isMainRequest() || 'main' !== $this->security->getFirewallConfig($request)?->getName()) {
            return;
        }
        $user = $this->security->getUser();
        if (!$user instanceof MailUser || $user->hasTwoFactor() || !$this->security->isGranted('ROLE_USER') || !$this->isRequired($user)) {
            return;
        }
        if (\in_array($route, self::ALLOWED, true) || str_starts_with($route, 'app_security_') || str_starts_with($route, 'app_doc')) {
            return;
        }
        $event->setResponse(new RedirectResponse($this->urls->generate('app_settings_security')));
    }

    public function isRequired(MailUser $user): bool
    {
        return match ($this->instance->current()->twoFactorPolicy) {
            'everyone' => true,
            'admins' => $user->isAdmin(),
            default => false,
        };
    }
}
