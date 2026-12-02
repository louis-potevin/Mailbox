<?php

declare(strict_types=1);

namespace App\Transfer;

use App\Billing\Plans;
use App\Entity\ConnectedAccount;
use App\Entity\Label;
use App\Entity\TransferJob;
use App\Repository\ConnectedAccountRepository;
use App\Repository\LabelRepository;
use App\Repository\TransferJobRepository;
use App\Security\MailKey;
use App\Security\SecretBox;
use App\Server\AgentException;
use App\Server\MailServerAgent;

/** Creates and ends transfers, with the passwords they need. */
final readonly class Transfers
{
    public function __construct(
        private TransferJobRepository $jobs,
        private ConnectedAccountRepository $accounts,
        private LabelRepository $labels,
        private MailServerAgent $agent,
        private SecretBox $box,
        private MailKey $mailKey,
        private Plans $plans,
    ) {
    }

    public function isAvailable(): bool
    {
        return $this->agent->isConfigured();
    }

    public function start(string $owner, ConnectedAccount $source, #[\SensitiveParameter] string $password, bool $continuous, ?\DateTimeImmutable $since, bool $label, string $inbox = 'INBOX'): TransferJob
    {
        foreach ($this->jobs->forOwner($owner) as $other) {
            if ($other->address === $source->address && ($other->isActive() || TransferJob::PAUSED === $other->status)) {
                throw new \InvalidArgumentException('This mailbox is already being transferred.');
            }
        }
        $job = new TransferJob($owner, $source);
        $job->continuous = $continuous;
        $job->since = $since;
        $job->inbox = $inbox;
        if ($label) {
            $own = $this->labels->findByName($owner, mb_substr($source->address, 0, 40));
            if (null === $own) {
                $own = new Label($owner);
                $own->name = mb_substr($source->address, 0, 40);
                $own->hue = $source->hue;
                $this->labels->save($own);
            }
            $job->keyword = $own->keyword;
        }
        // A password for this transfer alone: it ends with it.
        $target = bin2hex(random_bytes(24));
        $this->agent->createAppPassword($job->owner, $job->id, 'imap', $target, $this->mailKey->current());
        $job->targetSecret = $this->box->seal('transfer:'.$job->id, $target);
        $job->sourceSecret = $this->box->seal('transfer:'.$job->id, $password);
        $this->jobs->save($job);

        return $job;
    }

    /** The oldest go on when a plan allows fewer. */
    public function isAllowed(TransferJob $job): bool
    {
        $running = array_reverse(array_values(array_filter($this->jobs->forOwner($job->owner), static fn (TransferJob $j): bool => $j->continuous && TransferJob::DONE !== $j->status)));

        return array_any(\array_slice($running, 0, $this->plans->transfers($job->owner)), static fn (TransferJob $j): bool => $j->id === $job->id);
    }

    /** Whether one more mailbox can be received continuously. */
    public function canAdd(string $owner): bool
    {
        return \count(array_filter($this->jobs->forOwner($owner), static fn (TransferJob $j): bool => $j->continuous && TransferJob::DONE !== $j->status)) < $this->plans->transfers($owner);
    }

    /**
     * @return array{string, string}|null source and target passwords
     */
    public function passwords(TransferJob $job): ?array
    {
        $source = $this->box->open('transfer:'.$job->id, $job->sourceSecret);
        $target = $this->box->open('transfer:'.$job->id, $job->targetSecret);

        return null === $source || null === $target ? null : [$source, $target];
    }

    public function pause(TransferJob $job): void
    {
        if ($job->isActive()) {
            $job->status = TransferJob::PAUSED;
            $this->jobs->save($job);
        }
    }

    public function resume(TransferJob $job): void
    {
        if (TransferJob::PAUSED === $job->status || (TransferJob::FAILED === $job->status && '' !== $job->sourceSecret)) {
            $job->status = TransferJob::WAITING;
            $job->nextRunAt = new \DateTimeImmutable();
            $job->failures = 0;
            $job->error = '';
            $this->jobs->save($job);
        }
    }

    /** Forgets the passwords. What was copied stays. */
    public function end(TransferJob $job, string $status): void
    {
        try {
            $this->agent->deleteAppPassword($job->owner, $job->id);
        } catch (AgentException) {
            // Unusable without its secret, and removed with the account.
        }
        $job->status = $status;
        $job->sourceSecret = $job->targetSecret = '';
        $this->jobs->save($job);
        // A mailbox connected only to be transferred is not needed any more.
        $source = $this->accounts->own($job->owner, $job->sourceId);
        if (ConnectedAccount::SOURCE === $source?->mode) {
            $this->accounts->remove($source);
        }
    }

    public function remove(TransferJob $job): void
    {
        $this->end($job, TransferJob::DONE);
        $this->jobs->remove($job);
    }
}
