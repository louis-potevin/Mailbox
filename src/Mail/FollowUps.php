<?php

declare(strict_types=1);

namespace App\Mail;

use App\Imap\Exception\ImapException;
use App\Imap\SearchCriteria;
use App\Repository\FollowUpRepository;

/**
 * Sent messages that come back to Inbox when nobody answered them in time.
 * Checked when the mailbox is open, like snoozed messages: the server never
 * reads the mailbox without its owner.
 */
final readonly class FollowUps
{
    public const string KEYWORD = '$followup';

    public function __construct(
        private MailboxSession $mailbox,
        private MailboxReader $reader,
        private FollowUpRepository $followUps,
    ) {
    }

    public function remind(string $messageId, int $days): void
    {
        $this->followUps->add($this->mailbox->owner(), $messageId, new \DateTimeImmutable('+'.$days.' days'));
    }

    /** @return int how many came back */
    public function check(): int
    {
        $due = $this->followUps->due($this->mailbox->owner());
        if ([] === $due) {
            return 0;
        }
        $back = 0;
        try {
            $client = $this->mailbox->client();
            $sent = $this->reader->special('\\Sent')?->path;
            $answered = array_values(array_filter(['INBOX', $this->reader->special('\\Archive')?->path]));
            foreach ($due as $followUp) {
                $id = '<'.$followUp->messageId.'>';
                $reply = SearchCriteria::either(SearchCriteria::all()->header('In-Reply-To', $id), SearchCriteria::all()->header('References', $id));
                foreach ($answered as $folder) {
                    $client->select($folder, true);
                    if ([] !== $client->searchUids($reply)) {
                        continue 2;
                    }
                }
                if (null === $sent) {
                    continue;
                }
                $client->select($sent, true);
                $uids = $client->searchUids(SearchCriteria::all()->header('Message-ID', $id));
                if ([] === $uids) {
                    continue;
                }
                $copies = $client->copy([$uids[0]], 'INBOX');
                if ([] !== $copies) {
                    $client->select('INBOX');
                    $client->store($copies, ['\\Seen'], false);
                    $client->store($copies, [self::KEYWORD], true);
                }
                ++$back;
            }
        } catch (ImapException) {
            // Tried again at the next page.
            return 0;
        }
        $this->followUps->forget($due);

        return $back;
    }
}
