<?php

declare(strict_types=1);

namespace App\Mail;

use App\Entity\ConnectedAccount;
use App\Imap\Exception\CommandFailed;
use App\Imap\Exception\ImapException;
use App\Imap\ImapClient;
use App\Mail\Exception\InvalidCredentials;
use App\Mail\Exception\MailServerUnavailable;
use App\Space\SafeHost;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Opens authenticated IMAP connections to the instance's mail server.
 */
final readonly class ImapConnector
{
    private const int TIMEOUT_SECONDS = 15;

    public function __construct(
        #[Autowire(param: 'mailbox.imap_host')] private string $host,
        #[Autowire(param: 'mailbox.imap_port')] private int $port,
        #[Autowire(param: 'mailbox.imap_encryption')] private string $encryption,
        #[Autowire(param: 'mailbox.tls_verify')] private bool $verifyTls,
        private SafeHost $hosts,
    ) {
    }

    /**
     * A mailbox somewhere else.
     *
     * @throws InvalidCredentials
     * @throws MailServerUnavailable
     * @throws \InvalidArgumentException when the server cannot be used
     */
    public function connectTo(ConnectedAccount $account, #[\SensitiveParameter] string $password): ImapClient
    {
        $ip = $this->hosts->resolve($account->imapHost);

        return $this->open(fn (): ImapClient => ImapClient::connect($ip, $account->imapPort, 143 === $account->imapPort ? 'starttls' : 'ssl', $this->verifyTls || !$this->hosts->allowsPrivate(), self::TIMEOUT_SECONDS, $account->imapHost), $account->username, $password);
    }

    /**
     * @throws InvalidCredentials    the server refused the address or password
     * @throws MailServerUnavailable the server could not be reached or failed
     */
    public function connect(string $address, #[\SensitiveParameter] string $password): ImapClient
    {
        return $this->open(fn (): ImapClient => ImapClient::connect($this->host, $this->port, 'starttls' === $this->encryption ? 'starttls' : 'ssl', $this->verifyTls, self::TIMEOUT_SECONDS), $address, $password);
    }

    /**
     * @param callable(): ImapClient $connect
     */
    private function open(callable $connect, string $user, #[\SensitiveParameter] string $password): ImapClient
    {
        try {
            $client = $connect();
        } catch (ImapException $e) {
            throw new MailServerUnavailable($e);
        }
        try {
            $client->login($user, $password);
        } catch (CommandFailed $e) {
            $client->logout();
            // AUTHENTICATIONFAILED (RFC 5530), or a plain NO from older servers.
            if (\in_array($e->responseCode, ['AUTHENTICATIONFAILED', 'AUTHORIZATIONFAILED', 'EXPIRED', null], true)) {
                throw new InvalidCredentials();
            }
            throw new MailServerUnavailable($e);
        } catch (ImapException $e) {
            throw new MailServerUnavailable($e);
        }

        return $client;
    }
}
