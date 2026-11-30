<?php

declare(strict_types=1);

namespace App\Space;

use App\Mail\Exception\MailServerUnavailable;
use App\Mail\Exception\SpaceClosed;
use App\Security\MailUser;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Twig\Environment;
use Twig\Error\RuntimeError;

/** Says why another mailbox does not open, and what to do; the rest works. */
#[AsEventListener(priority: 10)]
final readonly class SpaceClosedListener
{
    public function __construct(
        private Environment $twig,
        private Security $security,
    ) {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        $e = $event->getThrowable();
        // Raised while a page was being written.
        while ($e instanceof RuntimeError && null !== $e->getPrevious()) {
            $e = $e->getPrevious();
        }
        $user = $this->security->getUser();
        $space = $user instanceof MailUser ? $user->space() : null;
        if (null === $space || (!$e instanceof SpaceClosed && !$e instanceof MailServerUnavailable)) {
            return;
        }
        $message = $e instanceof SpaceClosed ? $e->getMessage() : 'The server of this mailbox does not answer. Try again in a moment.';
        $event->allowCustomResponseCode();
        $event->setResponse(new Response($this->twig->render('security/space_closed.html.twig', ['account' => $space, 'message' => $message, 'password' => $e instanceof SpaceClosed]), $e instanceof SpaceClosed ? 403 : 503));
    }
}
