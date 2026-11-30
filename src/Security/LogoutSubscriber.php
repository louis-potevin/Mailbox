<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Http\Event\LogoutEvent;

/**
 * Forgets the stored IMAP password when the user signs out.
 */
#[AsEventListener(event: LogoutEvent::class)]
final readonly class LogoutSubscriber
{
    public function __construct(private CredentialVault $vault)
    {
    }

    public function __invoke(LogoutEvent $event): void
    {
        if (null !== $event->getResponse()) {
            $this->vault->clear($event->getRequest(), $event->getResponse());
        }
    }
}
