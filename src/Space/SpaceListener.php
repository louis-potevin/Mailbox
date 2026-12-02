<?php

declare(strict_types=1);

namespace App\Space;

use App\Billing\Plans;
use App\Security\MailUser;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Inside a space: only what concerns that mailbox. Pages of the account
 * itself open outside of it.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 2)]
final readonly class SpaceListener
{
    /** Pages of a mailbox; every other one belongs to the account. */
    private const string MAILBOX = '/^app_(mailbox|folder|starred|label|search|message|attachment|images|live|page_size|read|cleanup|compose|contacts|theme|themes|manifest|locale|preference|settings$|settings_(appearance|theme|themes|account|reading|folders|labels|mailboxes))/';

    public function __construct(
        private Security $security,
        private Plans $plans,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || !$request instanceof SpaceRequest || null === $request->space()) {
            return;
        }
        $outside = new RedirectResponse($request->getPathInfo().(null === $request->getQueryString() ? '' : '?'.$request->getQueryString()));
        $user = $this->security->getUser();
        if (!$user instanceof MailUser || !$this->security->isGranted('ROLE_USER')) {
            $event->setResponse($outside);

            return;
        }
        if (null === $user->space()) {
            throw new NotFoundHttpException('This mailbox is not connected.');
        }
        if (1 !== preg_match(self::MAILBOX, $request->attributes->getString('_route'))) {
            $event->setResponse($outside);

            return;
        }
        // Kept after a plan ends, but closed until it starts again.
        if (!$this->plans->allowsSpace($user->getAddress(), $user->space())) {
            $event->setResponse(new RedirectResponse('/settings/plan'));
        }
    }
}
