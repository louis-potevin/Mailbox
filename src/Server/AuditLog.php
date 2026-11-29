<?php

declare(strict_types=1);

namespace App\Server;

use App\Entity\AuditEntry;
use App\Repository\AuditEntryRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Records administrative actions (who, what, on what, from where).
 */
final class AuditLog
{
    public function __construct(
        private readonly AuditEntryRepository $entries,
        private readonly Security $security,
        private readonly RequestStack $requests,
    ) {
    }

    /**
     * @param array<string, scalar|null> $details never secrets
     */
    public function record(string $action, string $target, array $details = []): void
    {
        $this->entries->save(new AuditEntry(
            actor: $this->security->getUser()?->getUserIdentifier() ?? 'system',
            action: $action,
            target: mb_substr($target, 0, 254),
            details: $details,
            ip: (string) $this->requests->getCurrentRequest()?->getClientIp(),
        ));
    }
}
