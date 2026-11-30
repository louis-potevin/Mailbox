<?php

declare(strict_types=1);

namespace App\Mail;

use App\Entity\Snooze;
use App\Imap\Exception\ImapException;
use App\Repository\SnoozeRepository;
use App\Schedule\Scheduler;

use function Symfony\Component\Translation\t;

/**
 * Messages put aside for a while. They come back when the mailbox is open:
 * nothing is kept on the server that could open it without its owner.
 */
final readonly class Snoozer
{
    public const string FOLDER = 'Snoozed';

    public function __construct(
        private MailboxSession $mailbox,
        private MailboxWriter $writer,
        private SnoozeRepository $snoozes,
        private Scheduler $scheduler,
    ) {
    }

    /**
     * @param list<int> $uids
     */
    public function snooze(string $path, array $uids, string $until): Outcome
    {
        $at = $this->scheduler->at($until);
        $done = $this->writer->putAside($path, $uids, self::FOLDER, t('done.snoozed', ['n' => \count($uids)]));
        $this->snoozes->add($this->mailbox->owner(), $done->uids, $at);

        return $done;
    }

    /** Those whose moment has come. */
    public function wake(): int
    {
        $due = $this->snoozes->due($this->mailbox->owner());
        if ([] === $due) {
            return 0;
        }
        $uids = array_map(static fn (Snooze $s): int => $s->uid, $due);
        try {
            $client = $this->mailbox->client();
            $client->select(self::FOLDER);
            // Moved away by hand meanwhile: nothing to do for these.
            $there = array_map(intval(...), array_keys($client->fetch($uids, ['FLAGS'])));
            if ([] !== $there) {
                $client->store($there, ['\\Seen'], false);
                $client->move($there, 'INBOX');
            }
        } catch (ImapException) {
            // Tried again at the next page.
            return 0;
        }
        $this->snoozes->forget($due);

        return \count($there);
    }
}
