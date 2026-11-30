<?php

declare(strict_types=1);

namespace App\Command;

use App\Api\TokenManager;
use App\Repository\AccountDeletionRepository;
use App\Repository\ApiTokenRepository;
use App\Repository\AuditEntryRepository;
use App\Security\SessionEnder;
use App\Server\AccountCloser;
use App\Server\AgentException;
use App\Server\AuditLog;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand('app:maintenance', 'Deletes what is due: closed accounts, old sessions, expired tokens. Run it every hour.')]
final readonly class MaintenanceCommand
{
    public function __construct(
        private AccountDeletionRepository $deletions,
        private AccountCloser $closer,
        private SessionEnder $sessions,
        private AuditEntryRepository $auditEntries,
        private ApiTokenRepository $tokens,
        private TokenManager $manager,
        private AuditLog $audit,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $failed = false;
        foreach ($this->deletions->due() as $deletion) {
            try {
                $this->closer->erase($deletion->owner);
                $this->audit->record('account.delete', $deletion->owner);
            } catch (AgentException $e) {
                // Still due: tried again next time.
                $failed = true;
                $io->error($e->getMessage());
            }
        }
        $this->sessions->endIdle();
        $this->auditEntries->purge();
        foreach ($this->tokens->dead() as $token) {
            try {
                $this->manager->revoke($token);
            } catch (AgentException) {
                $failed = true;
            }
        }

        return $failed ? Command::FAILURE : Command::SUCCESS;
    }
}
