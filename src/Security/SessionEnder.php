<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\WebSession;
use App\Repository\WebSessionRepository;
use App\Server\AgentException;
use App\Server\MailServerAgent;
use Psr\Log\LoggerInterface;

/** Ends signed-in browsers, here and on the mail server. */
final readonly class SessionEnder
{
    public function __construct(
        private WebSessionRepository $sessions,
        private MailServerAgent $agent,
        private LoggerInterface $logger,
    ) {
    }

    public function end(WebSession $session): void
    {
        $session->endedAt = new \DateTimeImmutable();
        $this->sessions->save($session);
        $this->forget($session);
    }

    /** @param string|null $exceptId identifier kept in the session that stays */
    public function endAll(string $owner, ?string $exceptId = null): void
    {
        foreach ($this->sessions->findBy(['owner' => mb_strtolower($owner), 'endedAt' => null]) as $session) {
            if (null === $exceptId || hash('sha256', $exceptId) !== $session->id) {
                $this->end($session);
            }
        }
    }

    /** Those not used for a day: their cookies are gone by then. */
    public function endIdle(): void
    {
        foreach ($this->sessions->idle() as $session) {
            $this->end($session);
        }
        $this->sessions->purge();
    }

    private function forget(WebSession $session): void
    {
        if (!$this->agent->isConfigured()) {
            return;
        }
        try {
            $this->agent->deleteAppPassword($session->owner, $session->passwordId(), quiet: true);
        } catch (AgentException $e) {
            $this->logger->warning('Session password not removed: {error}', ['error' => $e->getMessage()]);
        }
    }
}
