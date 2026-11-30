<?php

declare(strict_types=1);

namespace App\Security;

use App\Mail\Exception\MailSessionExpired;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * When the stored IMAP password is gone, signs the user out and sends them
 * back to the sign-in page instead of showing an error.
 */
#[AsEventListener]
final readonly class MailSessionExpiredListener
{
    public function __construct(
        private Security $security,
        private UrlGeneratorInterface $urls,
    ) {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        if (!$event->getThrowable() instanceof MailSessionExpired) {
            return;
        }

        $this->security->logout(false);
        $session = $event->getRequest()->getSession();
        if ($session instanceof FlashBagAwareSessionInterface) {
            $session->getFlashBag()->add('notice', 'Your session has expired, please sign in again.');
        }
        $event->setResponse(new RedirectResponse($this->urls->generate(ImapAuthenticator::LOGIN_ROUTE)));
    }
}
