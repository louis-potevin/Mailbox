<?php

declare(strict_types=1);

namespace App\Mail;

use App\Imap\Exception\CommandFailed;
use App\Imap\ImapClient;

/**
 * Changes to the signed-in mailbox: flags, moves, deletion, folders.
 */
final class MailboxWriter
{
    public const ACTIONS = ['read', 'unread', 'flag', 'unflag', 'archive', 'junk', 'not-junk', 'trash', 'restore', 'delete', 'move', 'label', 'unlabel'];

    public function __construct(
        private readonly MailboxSession $mailbox,
        private readonly MailboxReader $reader,
    ) {
    }

    /**
     * Applies an action from the message list or the reading pane.
     *
     * @param list<int> $uids
     *
     * @return string what happened, for the confirmation message
     *
     * @throws \InvalidArgumentException on an unknown action, folder or label
     */
    public function apply(string $folderPath, array $uids, string $action, ?string $target = null): string
    {
        $uids = array_values(array_filter(array_map('intval', $uids), static fn (int $uid) => $uid > 0));
        if ([] === $uids) {
            throw new \InvalidArgumentException('No message selected.');
        }
        $folder = $this->reader->folder($folderPath) ?? throw new \InvalidArgumentException('Unknown folder.');
        if (!$folder->allows($action)) {
            throw new \InvalidArgumentException(sprintf('This is not possible in %s.', $folder->isInbox() ? 'Inbox' : $folder->name));
        }
        $client = $this->select($folderPath);
        $count = \count($uids);
        $messages = 1 === $count ? 'Message' : $count.' messages';

        switch ($action) {
            case 'read':
            case 'unread':
                $client->store($uids, ['\\Seen'], 'read' === $action);

                return sprintf('%s marked as %s', $messages, $action);
            case 'flag':
            case 'unflag':
                $client->store($uids, ['\\Flagged'], 'flag' === $action);

                return sprintf('%s %s', $messages, 'flag' === $action ? 'starred' : 'unstarred');
            case 'label':
            case 'unlabel':
                if (null === $target || 1 !== preg_match('/^\$label_[a-f0-9]{8}$/', $target)) {
                    throw new \InvalidArgumentException('Unknown label.');
                }
                $client->store($uids, [$target], 'label' === $action);

                return 'label' === $action ? 'Label applied' : 'Label removed';
            case 'archive':
                return $this->moveTo($client, $folderPath, $uids, $this->specialPath('\\Archive', 'Archive'), $messages.' archived');
            case 'junk':
                return $this->moveTo($client, $folderPath, $uids, $this->specialPath('\\Junk', 'Junk'), $messages.' moved to Junk');
            case 'not-junk':
                return $this->moveTo($client, $folderPath, $uids, 'INBOX', $messages.' moved to Inbox');
            case 'restore':
                return $this->restore($client, $folderPath, $uids, $messages);
            case 'trash':
                return $this->moveTo($client, $folderPath, $uids, $this->specialPath('\\Trash', 'Trash'), $messages.' moved to Trash');
            case 'delete':
                $client->expunge($uids);

                return $messages.' deleted for good';
            case 'move':
                $to = null === $target ? null : $this->reader->folder($target);
                if (null === $to) {
                    throw new \InvalidArgumentException('Unknown folder.');
                }

                return $this->moveTo($client, $folderPath, $uids, $to->path, sprintf('%s moved to %s', $messages, $to->isInbox() ? 'Inbox' : $to->fullName()));
        }

        throw new \InvalidArgumentException(sprintf('Unknown action "%s".', $action));
    }

    /**
     * Takes messages out of Trash: drafts go back to Drafts, the user's own
     * messages to Sent, the others to Inbox.
     *
     * @param list<int> $uids
     */
    private function restore(ImapClient $client, string $folderPath, array $uids, string $messages): string
    {
        $me = mb_strtolower($this->mailbox->address());
        $destinations = [];
        foreach ($this->reader->summaries($client, $uids, $folderPath) as $summary) {
            $to = match (true) {
                $summary->draft => $this->specialPath('\\Drafts', 'Drafts'),
                mb_strtolower($summary->from->address) === $me => $this->specialPath('\\Sent', 'Sent'),
                default => 'INBOX',
            };
            $destinations[$to][] = $summary->uid;
        }
        foreach ($destinations as $to => $group) {
            $client->move($group, (string) $to);
        }
        if ([] === $destinations) {
            throw new \InvalidArgumentException('This message is no longer in Trash.');
        }
        $only = 1 === \count($destinations) ? (string) array_key_first($destinations) : null;

        return sprintf('%s restored%s', $messages, null === $only ? '' : ' to '.('INBOX' === $only ? 'Inbox' : $only));
    }

    /**
     * Deletes every message of a folder (to empty Trash or Junk).
     */
    public function emptyFolder(string $folderPath): int
    {
        $client = $this->select($folderPath);
        $uids = $client->searchUids(\App\Imap\SearchCriteria::all());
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
            throw new \InvalidArgumentException(sprintf('A folder name cannot contain "%s".', $delimiter));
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
            throw new \InvalidArgumentException(sprintf('A folder name cannot contain "%s".', $folder->delimiter));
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
            $uids = $client->searchUids(\App\Imap\SearchCriteria::all()->keyword($keyword));
            $client->store($uids, [$keyword], false);
        }
    }

    /**
     * @param list<int> $uids
     */
    private function moveTo(ImapClient $client, string $from, array $uids, string $to, string $done): string
    {
        if ($from === $to) {
            return $done;
        }
        $client->move($uids, $to);

        return $done;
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
