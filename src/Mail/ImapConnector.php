<?php

declare(strict_types=1);

namespace App\Mail;

use App\Imap\Exception\CommandFailed;
use App\Imap\Exception\ImapException;
use App\Imap\ImapClient;
use App\Mail\Exception\InvalidCredentials;
use App\Mail\Exception\MailServerUnavailable;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Opens authenticated IMAP connections to the instance's mail server.
 */
final class ImapConnector
{
    private const TIMEOUT_SECONDS = 15;

    public function __construct(
        #[Autowire(param: 'mailbox.imap_host')] private readonly string $host,
        #[Autowire(param: 'mailbox.imap_port')] private readonly int $port,
        #[Autowire(param: 'mailbox.imap_encryption')] private readonly string $encryption,
        #[Autowire(param: 'mailbox.tls_verify')] private readonly bool $verifyTls,
    ) {
    }

    /**
     * @throws InvalidCredentials    the server refused the address or password
     * @throws MailServerUnavailable the server could not be reached or failed
     */
    public function connect(string $address, #[\SensitiveParameter] string $password): ImapClient
    {
        try {
            $client = ImapClient::connect($this->host, $this->port, 'starttls' === $this->encryption ? 'starttls' : 'ssl', $this->verifyTls, self::TIMEOUT_SECONDS);
        } catch (ImapException $e) {
            throw new MailServerUnavailable($e);
        }
        try {
            $client->login($address, $password);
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
