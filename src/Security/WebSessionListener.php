<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\WebSession;
use App\Repository\WebSessionRepository;
use App\Server\AgentException;
use App\Server\MailServerAgent;
use App\Server\SecurityNotifier;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Event\LogoutEvent;

/**
 * Keeps the list of signed-in browsers, and signs out those that were ended
 * from another one. Runs after the firewall and the second step.
 */
final readonly class WebSessionListener
{
    public const string KEY = 'mailbox.session';

    public function __construct(
        private Security $security,
        private WebSessionRepository $sessions,
        private SecurityNotifier $notifier,
        private MailServerAgent $agent,
        private CredentialVault $vault,
        private SessionEnder $ender,
        private LoggerInterface $logger,
        private UrlGeneratorInterface $urls,
    ) {
    }

    #[AsEventListener(event: KernelEvents::REQUEST, priority: 5)]
    public function onRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || !$request->hasPreviousSession() || 'main' !== $this->security->getFirewallConfig($request)?->getName()) {
            return;
        }
        $user = $this->security->getUser();
        // During the second step there is a user, without any role.
        if (!$user instanceof MailUser || !$this->security->isGranted('ROLE_USER')) {
            return;
        }
        $session = $request->getSession();
        $id = $session->get(self::KEY);
        if (!\is_string($id)) {
            $id = bin2hex(random_bytes(20));
            $session->set(self::KEY, $id);
            $new = new WebSession($id, $user->getAddress(), (string) $request->getClientIp(), (string) $request->headers->get('User-Agent'));
            $known = $this->sessions->knows($new);
            $this->sessions->save($new);
            $this->givePassword($request, $new);
            if (!$known) {
                $this->notifier->alert($user->getAddress(), 'New sign-in to your account', 'Your account was opened from a new device: {device}.', ['device' => $new->device()]);
            }

            return;
        }
        $known = $this->sessions->open($id);
        if (null === $known || $known->owner !== mb_strtolower($user->getAddress())) {
            $this->security->logout(false);
            if ($request->getSession() instanceof FlashBagAwareSessionInterface) {
                $request->getSession()->getFlashBag()->add('notice', 'You were signed out from another device.');
            }
            $event->setResponse(new RedirectResponse($this->urls->generate(ImapAuthenticator::LOGIN_ROUTE)));

            return;
        }
        if ($known->seenAt < new \DateTimeImmutable('-5 minutes')) {
            $known->seenAt = new \DateTimeImmutable();
            $known->ip = (string) $request->getClientIp();
            $this->sessions->save($known);
        }
    }

    #[AsEventListener]
    public function onLogout(LogoutEvent $event): void
    {
        $id = $event->getRequest()->hasSession() ? $event->getRequest()->getSession()->get(self::KEY) : null;
        $open = \is_string($id) ? $this->sessions->open($id) : null;
        if (null !== $open) {
            $this->ender->end($open);
        }
    }

    public function givePassword(Request $request, WebSession $session): void
    {
        $mailKey = $this->vault->mailKey($request);
        if (!$this->agent->isConfigured() || null === $mailKey) {
            return;
        }
        $password = bin2hex(random_bytes(24));
        try {
            $this->agent->createAppPassword($session->owner, $session->passwordId(), 'all', $password, $mailKey);
            $this->vault->setSessionPassword($request, $password);
        } catch (AgentException $e) {
            // The account's own password does as well, more slowly.
            $this->logger->warning('No session password: {error}', ['error' => $e->getMessage()]);
        }
    }
}
