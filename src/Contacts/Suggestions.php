<?php

declare(strict_types=1);

namespace App\Contacts;

use App\Imap\Exception\ImapException;
use App\Imap\ImapClient;
use App\Imap\SearchCriteria;
use App\Mail\Address;
use App\Mail\Exception\MailServerUnavailable;
use App\Mail\MailboxReader;
use App\Mail\MailboxSession;
use App\Repository\ContactRepository;
use App\Security\AccountKeys;
use App\Security\Credentials;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use ZBateson\MailMimeParser\Header\AddressHeader;
use ZBateson\MailMimeParser\Message;

/**
 * Who a message may be for: contacts, people recently written to, and people
 * who recently wrote. Those one answers come first; newsletters never.
 */
final readonly class Suggestions
{
    private const int SENT = 300;
    private const int RECEIVED = 200;
    private const string HEADERS = 'BODY.PEEK[HEADER.FIELDS (FROM TO CC LIST-UNSUBSCRIBE AUTO-SUBMITTED PRECEDENCE)]';
    private const string KEY = 'BODY[HEADER.FIELDS (FROM TO CC LIST-UNSUBSCRIBE AUTO-SUBMITTED PRECEDENCE)]';

    public function __construct(
        private ContactRepository $contacts,
        private MailboxSession $mailbox,
        private MailboxReader $reader,
        private CacheInterface $cache,
        private AccountKeys $keys,
        private Credentials $credentials,
        private RequestStack $requests,
    ) {
    }

    /**
     * @return list<array{address: string, name: string, contact: bool, members?: list<array{address: string, name: string}>}>
     */
    public function find(string $owner, string $query, int $limit = 8): array
    {
        return [...$this->groups($owner, $query), ...$this->people($owner, $query, $limit)];
    }

    /**
     * Groups whose name starts with what was typed, with their members.
     *
     * @return list<array{address: string, name: string, contact: bool, members: list<array{address: string, name: string}>}>
     */
    private function groups(string $owner, string $query): array
    {
        $q = self::fold($query);
        if ('' === $q) {
            return [];
        }
        $groups = [];
        foreach ($this->contacts->forOwner($owner) as $contact) {
            foreach ($contact->groups as $group) {
                if (str_starts_with(self::fold($group), $q)) {
                    $groups[$group][] = ['address' => $contact->address, 'name' => $contact->name];
                }
            }
        }
        ksort($groups, \SORT_NATURAL | \SORT_FLAG_CASE);
        $found = [];
        foreach (\array_slice($groups, 0, 3, true) as $group => $members) {
            $found[] = ['address' => '', 'name' => (string) $group, 'contact' => true, 'members' => $members];
        }

        return $found;
    }

    /**
     * @return list<array{address: string, name: string, contact: bool}>
     */
    private function people(string $owner, string $query, int $limit): array
    {
        $people = [];
        foreach ($this->correspondents($owner) as $address => [$name, $score]) {
            $people[$address] = ['name' => $name, 'score' => $score, 'contact' => false];
        }
        foreach ($this->contacts->forOwner($owner) as $contact) {
            $known = $people[$contact->address]['score'] ?? 0.0;
            $people[$contact->address] = [
                'name' => $contact->name ?: ($people[$contact->address]['name'] ?? ''),
                'score' => $known + 3 + ($contact->favorite ? 20 : 0) + min(10, $contact->timesContacted),
                'contact' => true,
            ];
        }
        unset($people[mb_strtolower($this->mailbox->address())]);

        $words = array_values(array_filter(explode(' ', self::fold($query))));
        $found = [];
        foreach ($people as $address => $person) {
            $bonus = self::match(self::fold($person['name']).' '.$address, $words);
            if (null !== $bonus) {
                $found[] = ['address' => (string) $address, 'name' => $person['name'], 'contact' => $person['contact'], 'score' => $person['score'] + $bonus];
            }
        }
        usort($found, static fn (array $a, array $b): int => $b['score'] <=> $a['score'] ?: strcmp($a['address'], $b['address']));

        return array_map(static fn (array $f): array => ['address' => $f['address'], 'name' => $f['name'], 'contact' => $f['contact']], \array_slice($found, 0, $limit));
    }

    public function forget(string $owner): void
    {
        $this->cache->delete(self::cacheKey($owner));
    }

    /**
     * @return array<string, array{string, float}> address => name, score
     */
    private function correspondents(string $owner): array
    {
        $key = $this->key();
        // Who one writes to is as private as the messages: sealed.
        $sealed = $this->cache->get(self::cacheKey($owner), function (ItemInterface $item) use ($key): string {
            $item->expiresAfter(900);
            $people = [];
            $add = static function (Address $a, float $score) use (&$people): void {
                $address = mb_strtolower($a->address);
                if (false === filter_var($address, \FILTER_VALIDATE_EMAIL) || 1 === preg_match('/^(no-?reply|ne-?pas-?repondre|do-?not-?reply|mailer-daemon|bounce|notifications?|newsletters?|digest|mailing)\b/', $address)) {
                    return;
                }
                $people[$address] = [$a->name ?: ($people[$address][0] ?? ''), ($people[$address][1] ?? 0.0) + $score];
            };
            try {
                $client = $this->mailbox->client();
                $sent = $this->reader->special('\\Sent');
                if (null !== $sent) {
                    foreach ($this->headers($client, $sent->path, self::SENT) as $i => $message) {
                        foreach (['To', 'Cc'] as $field) {
                            foreach (self::addresses($message, $field) as $a) {
                                $add($a, 2 + 4 * (1 - $i / self::SENT));
                            }
                        }
                    }
                }
                foreach ($this->headers($client, 'INBOX', self::RECEIVED) as $i => $message) {
                    $bulk = null !== $message->getHeader('List-Unsubscribe') || null !== $message->getHeader('Precedence') || null !== $message->getHeader('Auto-Submitted');
                    foreach ($bulk ? [] : self::addresses($message, 'From') as $a) {
                        $add($a, 1 + (1 - $i / self::RECEIVED));
                    }
                }
            } catch (ImapException|MailServerUnavailable) {
                // Contacts are enough; ask the server again soon.
                $item->expiresAfter(10);
            }

            return $this->keys->seal($key, (string) json_encode($people));
        });
        $people = json_decode((string) $this->keys->unseal($key, $sealed), true);

        return \is_array($people) ? $people : [];
    }

    private function key(): string
    {
        $request = $this->requests->getMainRequest() ?? throw new \LogicException('No request.');

        return $this->credentials->key($request, strtok($this->mailbox->owner(), '#') ?: '');
    }

    /**
     * @return list<\ZBateson\MailMimeParser\IMessage>
     */
    private function headers(ImapClient $client, string $folder, int $count): array
    {
        $client->select($folder, true);
        $uids = \array_slice($client->searchUids(SearchCriteria::all()), 0, $count);
        $rows = $client->fetch($uids, [self::HEADERS]);
        $messages = [];
        foreach ($uids as $uid) {
            $text = $rows[$uid][self::KEY] ?? null;
            if (\is_string($text) || $text instanceof \Stringable) {
                $messages[] = Message::from((string) $text, false);
            }
        }

        return $messages;
    }

    /**
     * @return list<Address>
     */
    private static function addresses(\ZBateson\MailMimeParser\IMessage $message, string $field): array
    {
        $header = $message->getHeader($field);
        if (!$header instanceof AddressHeader) {
            return [];
        }

        return array_map(static fn ($a): Address => new Address((string) $a->getEmail(), mb_substr(trim((string) $a->getName()), 0, 120)), array_values($header->getAddresses()));
    }

    /**
     * @param list<string> $words
     *
     * @return float|null null when a word is nowhere; more when words start with them
     */
    public static function match(string $text, array $words): ?float
    {
        $bonus = 0.0;
        foreach ($words as $word) {
            $at = mb_strpos($text, $word);
            if (false === $at) {
                return null;
            }
            $bonus += 0 === $at ? 15 : (1 === preg_match('/[\s@._-]'.preg_quote($word, '/').'/u', $text) ? 8 : 0);
        }

        return $bonus;
    }

    /** Lower case, without accents: "Lefevre" finds "Lefèvre". */
    public static function fold(string $text): string
    {
        $folded = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $text);

        return trim(false === $folded ? mb_strtolower($text) : $folded);
    }

    private static function cacheKey(string $owner): string
    {
        return 'correspondents.'.hash('sha256', mb_strtolower($owner));
    }
}
