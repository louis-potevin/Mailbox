<?php

declare(strict_types=1);

namespace App\Mail;

use App\Imap\ImapClient;
use App\Security\AccountKeys;
use App\Security\Credentials;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Who sent each message of a folder. Messages are encrypted and the mail
 * server keeps nothing of them in its indexes: opening thousands of them each
 * time would take long. Kept here sealed with the key of the account, which
 * only an open session has.
 */
final readonly class SenderIndex
{
    private const int DAYS = 30;
    private const int MAX = 30000;
    private const string HEADERS = 'BODY.PEEK[HEADER.FIELDS (FROM LIST-UNSUBSCRIBE)]';
    private const string HEADERS_KEY = 'BODY[HEADER.FIELDS (FROM LIST-UNSUBSCRIBE)]';

    public function __construct(
        private CacheItemPoolInterface $cacheApp,
        private AccountKeys $keys,
        private Credentials $credentials,
        private RequestStack $requests,
        private MailboxSession $mailbox,
    ) {
    }

    /**
     * @param list<int> $uids of the selected folder
     *
     * @return array<int, array{string, string, string}> uid => address, name, unsubscribe header ("" for none)
     */
    public function of(ImapClient $client, string $folder, array $uids): array
    {
        $key = $this->key();
        $item = null === $key ? null : $this->cacheApp->getItem('senders.'.hash('sha256', $this->mailbox->owner()."\0".$folder."\0".$client->select($folder)->uidValidity));
        $known = null !== $item && $item->isHit() && \is_string($item->get()) ? $this->open((string) $key, $item->get()) : [];
        $index = [];
        $missing = [];
        foreach ($uids as $uid) {
            isset($known[$uid]) ? $index[$uid] = $known[$uid] : $missing[] = $uid;
        }
        // By portions: thousands of headers at once would fill the memory.
        foreach (array_chunk($missing, 1000) as $chunk) {
            foreach ($client->fetch($chunk, [self::HEADERS]) as $uid => $row) {
                $value = $row[self::HEADERS_KEY] ?? '';
                $headers = \is_scalar($value) || $value instanceof \Stringable ? (string) $value : '';
                [$address, $name] = MailboxCleaner::sender($headers);
                $index[$uid] = [mb_substr($address, 0, 254), $name, 1 === preg_match('/^List-Unsubscribe:[ \t]*(.*(?:\r?\n[ \t].*)*)/im', $headers, $m) ? mb_substr(trim((string) preg_replace('/\s+/', ' ', $m[1])), 0, 1000) ?: '-' : ''];
            }
        }
        if (null !== $item && [] !== $missing && \count($index) <= self::MAX) {
            $item->set($this->keys->seal((string) $key, (string) gzcompress((string) json_encode($index, \JSON_INVALID_UTF8_SUBSTITUTE), 6)))->expiresAfter(self::DAYS * 86400);
            $this->cacheApp->save($item);
        }

        return $index;
    }

    /**
     * @return array<int, array{string, string, string}>
     */
    private function open(#[\SensitiveParameter] string $key, string $sealed): array
    {
        $packed = $this->keys->unseal($key, $sealed);
        $data = null === $packed ? null : json_decode((string) @gzuncompress($packed), true);

        return \is_array($data) ? $data : [];
    }

    /** None for programs: they only have the mail password. */
    private function key(): ?string
    {
        $request = $this->requests->getMainRequest();

        return null !== $request && $request->hasSession() && $request->hasPreviousSession() ? $this->credentials->key($request, strtok($this->mailbox->owner(), '#') ?: '') : null;
    }
}
