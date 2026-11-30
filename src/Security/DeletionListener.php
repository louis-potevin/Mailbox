<?php

declare(strict_types=1);

namespace App\Security;

use App\Repository\AccountDeletionRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/** An account about to be deleted only offers to keep it, or to sign out. */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 3)]
final readonly class DeletionListener
{
    private const array ALLOWED = ['app_account_pending', 'app_account_keep', 'app_data_export', 'app_sudo', 'app_logout', 'app_locale', 'app_theme_css', 'app_themes_css', 'app_manifest'];

    public function __construct(
        private Security $security,
        private AccountDeletionRepository $deletions,
        private UrlGeneratorInterface $urls,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || \in_array($request->attributes->getString('_route'), self::ALLOWED, true) || 'main' !== $this->security->getFirewallConfig($request)?->getName()) {
            return;
        }
        $user = $this->security->getUser();
        if ($user instanceof MailUser && $this->security->isGranted('ROLE_USER') && null !== $this->deletions->forOwner($user->getAddress())) {
            $event->setResponse(new RedirectResponse($this->urls->generate('app_account_pending')));
        }
    }
}
