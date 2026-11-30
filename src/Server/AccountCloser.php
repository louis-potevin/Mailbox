<?php

declare(strict_types=1);

namespace App\Server;

use App\Entity\AccountDeletion;
use App\Entity\RetiredAddress;
use App\Repository\AccountDeletionRepository;
use App\Repository\AliasRepository;
use App\Repository\AppPasswordRepository;
use App\Repository\RetiredAddressRepository;
use App\Repository\ScheduledMessageRepository;
use App\Repository\TransferJobRepository;
use App\Security\SecretBox;
use App\Security\SessionEnder;
use App\Transfer\Transfers;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Deletes accounts: at once, or after a delay during which the owner can
 * change their mind.
 */
final readonly class AccountCloser
{
    public function __construct(
        private MailServerAgent $agent,
        private AccountData $data,
        private AccountDeletionRepository $deletions,
        private RetiredAddressRepository $retired,
        private AppPasswordRepository $appPasswords,
        private SessionEnder $sessions,
        private TransferJobRepository $jobs,
        private Transfers $transfers,
        private AliasRepository $aliases,
        private ScheduledMessageRepository $scheduled,
        private SecurityNotifier $notifier,
        private SecretBox $box,
        #[Autowire(env: 'int:MAILBOX_DELETION_DAYS')] private int $days,
    ) {
    }

    public function delay(): int
    {
        return max(0, $this->days);
    }

    /**
     * @return AccountDeletion|null null when it was deleted at once
     */
    public function request(string $address, ?string $sessionId): ?AccountDeletion
    {
        // Whatever could act on the account stops now; this browser stays.
        $this->sessions->endAll($address, $sessionId);
        foreach ($this->appPasswords->forOwner($address) as $app) {
            $this->agent->deleteAppPassword($address, $app->id);
            $this->appPasswords->remove($app);
        }
        foreach ($this->data->tokens($address) as $id) {
            $this->agent->deleteAppPassword($address, $id);
        }
        $this->data->revokeTokens($address);
        foreach ($this->jobs->forOwner($address) as $job) {
            $this->transfers->remove($job);
        }
        // Nothing leaves any more in their name.
        foreach ($this->scheduled->forOwner($address) as $message) {
            $this->scheduled->remove($message);
        }
        if (0 === $this->delay()) {
            $this->erase($address);

            return null;
        }
        $deletion = $this->deletions->forOwner($address) ?? new AccountDeletion($address, new \DateTimeImmutable('+'.$this->delay().' days'));
        $this->deletions->save($deletion);
        $this->notifier->alert($address, 'Your account will be deleted', 'You asked to delete your account. Everything will be erased on {date}. To keep it, sign in before that day.', ['date' => $deletion->purgeAt->format('Y-m-d')]);

        return $deletion;
    }

    public function cancel(string $address): void
    {
        $deletion = $this->deletions->forOwner($address);
        if (null !== $deletion) {
            $this->deletions->remove($deletion);
            $this->notifier->alert($address, 'Your account is kept', 'The deletion of your account was cancelled.');
        }
    }

    /** Deletes the mailbox and all that is known of the account. */
    public function erase(string $address): void
    {
        foreach ($this->aliases->forOwner($address) as $alias) {
            $this->retire($alias->address);
        }
        $this->agent->deleteAccount($address);
        $this->data->erase($address);
        $this->retire($address);
    }

    public function retire(string $address): void
    {
        $digest = $this->digest($address);
        if (null === $this->retired->find($digest)) {
            $this->retired->save(new RetiredAddress($digest));
        }
    }

    public function wasUsed(string $address): bool
    {
        return null !== $this->retired->find($this->digest($address));
    }

    private function digest(string $address): string
    {
        return $this->box->digest('retired-address', mb_strtolower($address));
    }
}
