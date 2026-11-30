<?php

declare(strict_types=1);

namespace App\Security;

use App\Mail\Exception\InvalidCredentials;
use App\Mail\Exception\MailServerUnavailable;
use App\Mail\ImapConnector;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * Checks a password typed again against the one of the open session, without
 * asking the mail server; few tries.
 */
final readonly class PasswordCheck
{
    public function __construct(
        private CredentialVault $vault,
        private MailPassword $passwords,
        private ImapConnector $imap,
        #[Target('sudo')] private RateLimiterFactoryInterface $limiter,
    ) {
    }

    public function isCorrect(Request $request, string $address, #[\SensitiveParameter] string $password): bool
    {
        $limiter = $this->limiter->create($address);
        if (!$limiter->consume()->isAccepted()) {
            throw new \InvalidArgumentException('Too many tries. Wait 15 minutes.');
        }
        $known = $this->vault->password($request);
        $effective = $this->passwords->effective($address, $password);
        if (!(null === $known ? $this->isAccepted($address, $effective) : hash_equals($known, $effective))) {
            return false;
        }
        $limiter->reset();

        return true;
    }

    /** The session was opened with a passkey: only the mail server can tell. */
    private function isAccepted(string $address, #[\SensitiveParameter] string $password): bool
    {
        try {
            $this->imap->connect($address, $password)->logout();

            return true;
        } catch (InvalidCredentials) {
            return false;
        } catch (MailServerUnavailable) {
            throw new \InvalidArgumentException('The mail server is unavailable, try again in a moment.');
        }
    }
}
