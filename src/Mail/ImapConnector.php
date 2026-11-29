<?php

declare(strict_types=1);

namespace App\Mail;

use App\Mail\Exception\InvalidCredentials;
use App\Mail\Exception\MailServerUnavailable;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Webklex\PHPIMAP\Client;
use Webklex\PHPIMAP\ClientManager;
use Webklex\PHPIMAP\Exceptions\AuthFailedException;
use Webklex\PHPIMAP\Exceptions\ImapBadRequestException;
use Webklex\PHPIMAP\Exceptions\ImapServerErrorException;
use Webklex\PHPIMAP\Exceptions\ResponseException;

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
    public function connect(string $address, #[\SensitiveParameter] string $password): Client
    {
        $client = (new ClientManager([
            'options' => [
                // Messages are addressed by UID everywhere in the application.
                'sequence' => \Webklex\PHPIMAP\IMAP::ST_UID,
                'fetch_order' => 'desc',
                'soft_fail' => false,
            ],
        ]))->make([
            'host' => $this->host,
            'port' => $this->port,
            'protocol' => 'imap',
            'encryption' => 'starttls' === $this->encryption ? 'starttls' : 'ssl',
            'validate_cert' => $this->verifyTls,
            'username' => $address,
            'password' => $password,
            'timeout' => self::TIMEOUT_SECONDS,
        ]);

        try {
            $client->connect();
        } catch (AuthFailedException|ImapBadRequestException) {
            throw new InvalidCredentials();
        } catch (ResponseException|ImapServerErrorException|\Webklex\PHPIMAP\Exceptions\ConnectionFailedException $e) {
            // A refused LOGIN surfaces as a response error with some servers.
            if (self::isAuthenticationFailure($e)) {
                throw new InvalidCredentials();
            }
            throw new MailServerUnavailable($e);
        }

        return $client;
    }

    private static function isAuthenticationFailure(\Throwable $e): bool
    {
        for ($cause = $e; null !== $cause; $cause = $cause->getPrevious()) {
            if (str_contains(strtoupper($cause->getMessage()), 'AUTHENTICATIONFAILED')) {
                return true;
            }
        }

        return false;
    }
}
