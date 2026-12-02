<?php

declare(strict_types=1);

namespace App\Mail;

use App\Imap\Exception\CommandFailed;
use App\Imap\ImapClient;
use App\Imap\SearchCriteria;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatableInterface;

use function Symfony\Component\Translation\t;

/**
 * Changes to the signed-in mailbox: flags, moves, deletion, folders.
 */
final readonly class MailboxWriter
{
    public const array ACTIONS = ['read', 'unread', 'flag', 'unflag', 'archive', 'junk', 'not-junk', 'trash', 'restore', 'delete', 'move', 'label', 'unlabel'];

    public function __construct(
        private MailboxSession $mailbox,
        private MailboxReader $reader,
    ) {
    }

    /**
     * Applies an action from the message list or the reading pane.
     *
     * @param list<int> $uids
     *
     * @return Outcome what happened, for the confirmation message
     *
     * @throws \InvalidArgumentException on an unknown action, folder or label
     */
    public function apply(string $folderPath, array $uids, string $action, ?string $target = null): Outcome
    {
        $uids = array_values(array_filter(array_map(intval(...), $uids), static fn (int $uid): bool => $uid > 0));
        if ([] === $uids) {
            throw new \InvalidArgumentException('No message selected.');
        }
        $folder = $this->reader->folder($folderPath) ?? throw new \InvalidArgumentException('Unknown folder.');
        if (!$folder->allows($action)) {
            throw new \InvalidArgumentException('This is not possible in this folder.');
        }
        $client = $this->select($folderPath);
        $count = \count($uids);

        switch ($action) {
            case 'read':
            case 'unread':
                $client->store($uids, ['\\Seen'], 'read' === $action);

                return self::done('marked '.$action, $count);
            case 'flag':
            case 'unflag':
                $client->store($uids, ['\\Flagged'], 'flag' === $action);

                return self::done('flag' === $action ? 'starred' : 'unstarred', $count);
            case 'label':
            case 'unlabel':
                if (null === $target || 1 !== preg_match('/^\$label_[a-f0-9]{8}$/', $target)) {
                    throw new \InvalidArgumentException('Unknown label.');
                }
                $client->store($uids, [$target], 'label' === $action);

                return new Outcome(t('label' === $action ? 'Label applied' : 'Label removed'));
            case 'archive':
                return $this->moveTo($client, $folderPath, $uids, $this->specialPath('\\Archive', 'Archive'), self::done('archived', $count));
            case 'junk':
                return $this->moveTo($client, $folderPath, $uids, $this->specialPath('\\Junk', 'Junk'), self::done('moved to junk', $count));
            case 'not-junk':
                return $this->moveTo($client, $folderPath, $uids, 'INBOX', self::done('moved to inbox', $count));
            case 'restore':
                return $this->restore($client, $folderPath, $uids);
            case 'trash':
                return $this->moveTo($client, $folderPath, $uids, $this->specialPath('\\Trash', 'Trash'), self::done('moved to trash', $count));
            case 'delete':
                $client->expunge($uids);

                return self::done('deleted', $count);
            case 'move':
                $to = null === $target ? null : $this->reader->folder($target);
                if (null === $to) {
                    throw new \InvalidArgumentException('Unknown folder.');
                }

                return $this->moveTo($client, $folderPath, $uids, $to->path, self::done('moved', $count, match (true) {
                    $to->isInbox() => t('folder.Inbox'),
                    null !== $to->specialUse => t('folder.'.ltrim($to->specialUse, '\\')),
                    default => $to->fullName(),
                }));
        }

        throw new \InvalidArgumentException(\sprintf('Unknown action "%s".', $action));
    }

    /**
     * Moves messages to a folder of the application, made if needed.
     *
     * @param list<int> $uids
     */
    public function putAside(string $folderPath, array $uids, string $to, TranslatableMessage $done): Outcome
    {
        if ([] === $uids || true !== $this->reader->folder($folderPath)?->allows('move')) {
            throw new \InvalidArgumentException('This is not possible in this folder.');
        }
        if (null === $this->reader->folder($to)) {
            $this->createFolder($to);
        }

        return $this->moveTo($this->select($folderPath), $folderPath, $uids, $to, new Outcome($done));
    }

    /**
     * Applies an action to every message of a folder that matches, however
     * many there are.
     *
     * @throws \InvalidArgumentException as apply()
     */
    public function applyToAll(string $folderPath, SearchCriteria $criteria, string $action, ?string $target = null): Outcome
    {
        // Long folders take a while; the connection must not be cut in the middle.
        set_time_limit(300);
        $uids = $this->select($folderPath)->searchUids($criteria);
        if ([] === $uids) {
            throw new \InvalidArgumentException('No message matches any more.');
        }

        return $this->apply($folderPath, $uids, $action, $target);
    }

    /**
     * Takes messages out of Trash: drafts go back to Drafts, the user's own
     * messages to Sent, the others to Inbox.
     *
     * @param list<int> $uids
     */
    private function restore(ImapClient $client, string $folderPath, array $uids): Outcome
    {
        $me = mb_strtolower($this->mailbox->address());
        $destinations = [];
        // What one sent to oneself was received as well: that copy says so.
        $key = 'BODY[HEADER.FIELDS (DELIVERED-TO RECEIVED)]';
        $received = array_filter($client->fetch($uids, ['BODY.PEEK[HEADER.FIELDS (DELIVERED-TO RECEIVED)]']), static fn (array $row): bool => \is_scalar($row[$key] ?? null) && '' !== trim((string) $row[$key]));
        foreach ($this->reader->summaries($client, $uids, $folderPath) as $summary) {
            $to = match (true) {
                $summary->draft => $this->specialPath('\\Drafts', 'Drafts'),
                mb_strtolower($summary->from->address) === $me && !isset($received[$summary->uid]) => $this->specialPath('\\Sent', 'Sent'),
                default => 'INBOX',
            };
            $destinations[$to][] = $summary->uid;
        }
        foreach ($destinations as $to => $group) {
            $client->move($group, $to);
        }
        if ([] === $destinations) {
            throw new \InvalidArgumentException('This message is no longer in Trash.');
        }

        return self::done('restored', \count($uids));
    }

    /**
     * Adds or removes flags of one message (an invitation's answer).
     *
     * @param list<string> $flags
     */
    public function setKeywords(string $folderPath, int $uid, array $flags, bool $add): void
    {
        if ([] !== $flags) {
            $this->select($folderPath)->store([$uid], $flags, $add);
        }
    }

    public function markAllRead(string $folderPath): int
    {
        $client = $this->select($folderPath);
        $uids = $client->searchUids(SearchCriteria::all()->flag('UNSEEN'));
        $client->store($uids, ['\\Seen'], true);

        return \count($uids);
    }

    /**
     * Deletes every message of a folder (to empty Trash or Junk).
     */
    public function emptyFolder(string $folderPath): int
    {
        $client = $this->select($folderPath);
        $uids = $client->searchUids(SearchCriteria::all());
        $client->expunge($uids);

        return \count($uids);
    }

    /**
     * @param string|null $parent path of the parent folder, null for top level
     *
     * @return string path of the new folder
     */
    public function createFolder(string $name, ?string $parent = null): string
    {
        $name = self::validName($name);
        $delimiter = '/';
        if (null !== $parent) {
            $folder = $this->reader->folder($parent) ?? throw new \InvalidArgumentException('Unknown parent folder.');
            $delimiter = $folder->delimiter;
        }
        if (str_contains($name, $delimiter)) {
            throw new \InvalidArgumentException('This character separates folders and cannot be used in a name.');
        }
        $path = (null === $parent ? '' : $parent.$delimiter).mb_convert_encoding($name, 'UTF7-IMAP', 'UTF-8');
        try {
            $this->mailbox->client()->createMailbox($path);
        } catch (CommandFailed $e) {
            throw new \InvalidArgumentException('ALREADYEXISTS' === $e->responseCode ? 'A folder with this name already exists.' : 'The server refused to create this folder.', 0, $e);
        }

        return $path;
    }

    public function renameFolder(string $path, string $newName): string
    {
        $folder = $this->reader->folder($path) ?? throw new \InvalidArgumentException('Unknown folder.');
        if ($folder->isSpecial()) {
            throw new \InvalidArgumentException('Special folders cannot be renamed.');
        }
        $newName = self::validName($newName);
        if (str_contains($newName, $folder->delimiter)) {
            throw new \InvalidArgumentException('This character separates folders and cannot be used in a name.');
        }
        $parent = 0 === $folder->depth ? '' : substr($path, 0, (int) strrpos($path, $folder->delimiter) + 1);
        $newPath = $parent.mb_convert_encoding($newName, 'UTF7-IMAP', 'UTF-8');
        try {
            $this->mailbox->client()->renameMailbox($path, $newPath);
        } catch (CommandFailed $e) {
            throw new \InvalidArgumentException('The server refused to rename this folder.', 0, $e);
        }

        return $newPath;
    }

    public function deleteFolder(string $path): void
    {
        $folder = $this->reader->folder($path) ?? throw new \InvalidArgumentException('Unknown folder.');
        if ($folder->isSpecial()) {
            throw new \InvalidArgumentException('Special folders cannot be deleted.');
        }
        try {
            $this->mailbox->client()->deleteMailbox($path);
        } catch (CommandFailed $e) {
            throw new \InvalidArgumentException('The server refused to delete this folder (it may still contain sub-folders).', 0, $e);
        }
    }

    /**
     * Removes a label's keyword from every message of every folder.
     */
    public function forgetKeyword(string $keyword): void
    {
        $client = $this->mailbox->client();
        foreach ($this->reader->folders() as $folder) {
            $client->select($folder->path);
            $uids = $client->searchUids(SearchCriteria::all()->keyword($keyword));
            $client->store($uids, [$keyword], false);
        }
    }

    /**
     * @param list<int> $uids
     */
    private function moveTo(ImapClient $client, string $from, array $uids, string $to, Outcome $done): Outcome
    {
        if ($from === $to) {
            return $done;
        }
        $moved = $client->move($uids, $to);

        return new Outcome($done->message, $to, $moved, $from);
    }

    /**
     * Path of a special folder, created under its usual name if the server
     * has none.
     */
    private function specialPath(string $specialUse, string $defaultName): string
    {
        $folder = $this->reader->special($specialUse) ?? $this->reader->folder($defaultName);
        if (null !== $folder) {
            return $folder->path;
        }
        $this->mailbox->client()->createMailbox($defaultName);

        return $defaultName;
    }

    private function select(string $folderPath): ImapClient
    {
        $client = $this->mailbox->client();
        try {
            $client->select($folderPath);
        } catch (CommandFailed $e) {
            throw new \InvalidArgumentException('Unknown folder.', 0, $e);
        }

        return $client;
    }

    /** "3 messages archived": see the "done.*" keys of the catalogues. */
    private static function done(string $what, int $count, string|TranslatableInterface $folder = ''): Outcome
    {
        return new Outcome(t('done.'.$what, ['n' => $count, 'folder' => $folder]));
    }

    private static function validName(string $name): string
    {
        $name = trim(preg_replace('/[\x00-\x1f\x7f]+/u', '', $name) ?? '');
        if ('' === $name || mb_strlen($name) > 100 || str_contains($name, '*') || str_contains($name, '%')) {
            throw new \InvalidArgumentException('Folder names are 1 to 100 characters, without * or %.');
        }
        if (0 === strcasecmp($name, 'INBOX')) {
            throw new \InvalidArgumentException('This name is reserved.');
        }

        return $name;
    }
}
