<?php

declare(strict_types=1);

namespace App\Server;

use App\Entity\InstanceSettings;
use App\Mail\Exception\InvalidCredentials;
use App\Mail\ImapConnector;
use App\Repository\BlockedSenderRepository;
use App\Repository\ContactRepository;
use App\Repository\MailFilterRepository;
use App\Repository\UserSettingsRepository;
use App\Security\MailPassword;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Client of the mail server agent: a small HTTP service next to Postfix and
 * Dovecot that performs named operations (accounts, Sieve scripts, block
 * lists, settings). The web application never edits mail server files.
 *
 * When no agent is configured (Mailbox used with an external provider),
 * isConfigured() is false and the screens that need it say so.
 */
final readonly class MailServerAgent
{
    public function __construct(
        private HttpClientInterface $http,
        private SieveCompiler $sieve,
        private BlockedSenderRepository $blocked,
        private MailFilterRepository $filters,
        private UserSettingsRepository $settings,
        private ContactRepository $contacts,
        private ImapConnector $imap,
        private MailPassword $passwords,
        private LoggerInterface $logger,
        #[Autowire(param: 'mailbox.agent_url')] private string $url,
        #[Autowire(param: 'mailbox.agent_token')] private string $token,
    ) {
    }

    public function isConfigured(): bool
    {
        return '' !== $this->url && '' !== $this->token;
    }

    /**
     * @return array<string, mixed> versions, queue, disk, accounts count
     */
    public function status(): array
    {
        return $this->call('GET', '/status');
    }

    /**
     * @return array{accounts: list<array{address: string, enabled: bool, usage: int, messages: int, quota: int}>, total: int, disabled: int}
     */
    public function accounts(string $search = '', int $offset = 0, int $limit = 50): array
    {
        $data = $this->call('POST', '/accounts/list', ['search' => $search, 'offset' => $offset, 'limit' => $limit]);

        return ['accounts' => $data['accounts'] ?? [], 'total' => (int) ($data['total'] ?? 0), 'disabled' => (int) ($data['disabled'] ?? 0)];
    }

    public function createAccount(string $address, #[\SensitiveParameter] string $password, int $quotaMb): void
    {
        $this->call('POST', '/accounts', ['address' => $address, 'password' => $password, 'quota_mb' => $quotaMb]);
    }

    public function setPassword(string $address, #[\SensitiveParameter] string $password, #[\SensitiveParameter] ?string $mailKey = null): void
    {
        $this->setServerPassword($address, $this->passwords->effective($address, $password), $mailKey);
    }

    public function setEnabled(string $address, bool $enabled): void
    {
        $this->call('POST', '/accounts/enabled', ['address' => $address, 'enabled' => $enabled]);
    }

    /** Whether a refused sign-in with the right password comes from a disabled account. */
    public function isSuspended(string $address, #[\SensitiveParameter] string $password): bool
    {
        if (!$this->isConfigured()) {
            return false;
        }
        try {
            return true === ($this->call('POST', '/accounts/suspended', ['address' => $address, 'password' => $this->passwords->effective($address, $password)])['suspended'] ?? false);
        } catch (AgentException) {
            return false;
        }
    }

    public function setQuota(string $address, int $quotaMb): void
    {
        $this->call('POST', '/accounts/quota', ['address' => $address, 'quota_mb' => $quotaMb]);
    }

    public function deleteAccount(string $address): void
    {
        $this->call('POST', '/accounts/delete', ['address' => $address]);
    }

    /**
     * Changes the signed-in user's password after checking the current one
     * against the mail server itself.
     *
     * @throws \InvalidArgumentException with a message for the user
     */
    public function changeOwnPassword(string $address, #[\SensitiveParameter] string $current, #[\SensitiveParameter] string $new, #[\SensitiveParameter] ?string $mailKey): void
    {
        try {
            $client = $this->imap->connect($address, $this->passwords->effective($address, $current));
            $client->logout();
        } catch (InvalidCredentials) {
            throw new \InvalidArgumentException('Your current password is not correct.');
        }
        $this->setPassword($address, $new, $mailKey);
    }

    /**
     * Replaces what the mail server expects, without changing the account's
     * password (see MailPassword).
     */
    public function setServerPassword(string $address, #[\SensitiveParameter] string $password, #[\SensitiveParameter] ?string $mailKey = null): void
    {
        $this->call('POST', '/accounts/password', ['address' => $address, 'password' => $password, 'key' => $mailKey ?? '']);
    }

    /**
     * A password for one application, limited to a use.
     *
     * @param 'all'|'imap'|'smtp' $usage
     */
    public function createAppPassword(string $address, string $id, string $usage, #[\SensitiveParameter] string $password, #[\SensitiveParameter] ?string $mailKey): void
    {
        $this->call('POST', '/app-passwords', ['address' => $address, 'id' => $id, 'usage' => $usage, 'password' => $password, 'key' => $mailKey ?? '']);
    }

    /** @param string|null $id null for all those of the account */
    public function deleteAppPassword(string $address, ?string $id, bool $quiet = false): void
    {
        $this->call('POST', '/app-passwords/delete', ['address' => $address, 'id' => $id ?? '', 'quiet' => $quiet]);
    }

    /**
     * The key of the account's messages, for who knows its password.
     *
     * @return string|null null when they are locked: the password was reset
     */
    public function openMailKey(string $address, #[\SensitiveParameter] string $password): ?string
    {
        try {
            return (string) $this->call('POST', '/keys/open', ['address' => $address, 'password' => $password])['key'];
        } catch (AgentException $e) {
            if ('locked' === $e->getMessage()) {
                return null;
            }
            throw $e;
        }
    }

    /**
     * Unlocks the messages with the recovery key or the former password, and
     * locks them with the one in force.
     *
     * @return string|null null when the secret is wrong
     */
    public function recoverMailKey(string $address, #[\SensitiveParameter] string $secret, #[\SensitiveParameter] string $password): ?string
    {
        try {
            return (string) $this->call('POST', '/keys/recover', ['address' => $address, 'secret' => $secret, 'password' => $password])['key'];
        } catch (AgentException $e) {
            if ('wrong secret' === $e->getMessage()) {
                return null;
            }
            throw $e;
        }
    }

    /** New keys: the messages of before stay unreadable for good. */
    public function restartMailKey(string $address, #[\SensitiveParameter] string $password): string
    {
        return (string) $this->call('POST', '/keys/restart', ['address' => $address, 'password' => $password])['key'];
    }

    /** A new recovery key, to show once. */
    public function newRecoveryKey(string $address, #[\SensitiveParameter] string $mailKey): string
    {
        return (string) $this->call('POST', '/keys/recovery', ['address' => $address, 'key' => $mailKey])['key'];
    }

    public function dropRecoveryKey(string $address, #[\SensitiveParameter] string $mailKey): void
    {
        $this->call('POST', '/keys/recovery/delete', ['address' => $address, 'key' => $mailKey]);
    }

    public function createAlias(string $address, string $alias): void
    {
        $this->call('POST', '/aliases', ['address' => $address, 'alias' => $alias]);
    }

    public function deleteAlias(string $address, string $alias): void
    {
        $this->call('POST', '/aliases/delete', ['address' => $address, 'alias' => $alias]);
    }

    /** A message of the service itself, from no-reply. */
    public function notify(string $to, string $name, string $subject, string $text): void
    {
        $this->call('POST', '/notices', ['to' => $to, 'name' => $name, 'subject' => $subject, 'text' => $text]);
    }

    /**
     * A message its author scheduled; a copy goes to Sent.
     *
     * @param list<string> $recipients
     * @param string       $raw        in base 64
     */
    public function sendScheduled(string $from, array $recipients, string $raw): void
    {
        $this->call('POST', '/messages', ['from' => $from, 'recipients' => $recipients, 'raw' => $raw]);
    }

    /**
     * Instance-wide block list, enforced by Postfix during the SMTP dialogue.
     *
     * @param list<array{pattern: string, action: string}> $entries
     */
    public function setBlocklist(array $entries): void
    {
        $this->call('PUT', '/blocklist', ['entries' => $entries]);
    }

    public function applySettings(InstanceSettings $settings): void
    {
        $this->call('PUT', '/settings', [
            'message_size_limit_mb' => $settings->maxMessageSizeMb,
            'outbound' => $settings->outboundEnabled,
            'relay_host' => $settings->relayHost,
            'recipient_limit' => $settings->maxRecipientsPerMessage,
            'hourly_limit' => $settings->maxMessagesPerHour,
            'greylisting' => $settings->greylisting,
            'spam_threshold' => $settings->spamThreshold,
        ]);
    }

    /** The user's rules as the Sieve script the mail server runs. */
    public function script(string $address): string
    {
        return $this->sieve->compile(
            $address,
            $this->blocked->forOwner($address),
            $this->filters->forOwner($address),
            $this->settings->forAddress($address),
            $this->contacts->forOwner($address),
            static fn (string $path): string => mb_convert_encoding($path, 'UTF-8', 'UTF7-IMAP'),
        );
    }

    /**
     * Compiles the user's blocked senders, filters and vacation responder to
     * Sieve and installs the script. Without an agent, the rules are kept
     * and applied once one is configured.
     *
     * @return bool whether the mail server now runs the rules
     */
    public function syncUserRules(string $address): bool
    {
        if (!$this->isConfigured()) {
            return false;
        }
        $script = $this->script($address);
        try {
            $this->call('PUT', '/sieve', ['address' => $address, 'script' => $script]);

            return true;
        } catch (AgentException $e) {
            $this->logger->error('Sieve script not installed: {error}', ['error' => $e->getMessage(), 'address' => $address]);

            return false;
        }
    }

    /**
     * @param array<string, mixed>|null $body
     *
     * @return array<string, mixed>
     *
     * @throws AgentException
     */
    private function call(string $method, string $path, ?array $body = null): array
    {
        if (!$this->isConfigured()) {
            throw new AgentException('No mail server agent is configured (MAILBOX_AGENT_URL).');
        }
        try {
            $response = $this->http->request($method, rtrim($this->url, '/').$path, [
                'headers' => ['Authorization' => 'Bearer '.$this->token],
                'json' => $body,
                'timeout' => 20,
            ]);
            $data = $response->toArray(false);
            if ($response->getStatusCode() >= 400) {
                throw new AgentException((string) ($data['error'] ?? 'The mail server agent refused the operation.'));
            }

            return $data;
        } catch (ExceptionInterface $e) {
            throw new AgentException('The mail server agent cannot be reached.', 0, $e);
        }
    }
}
