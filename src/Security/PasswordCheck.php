<?php

declare(strict_types=1);

namespace App\Security;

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
        if (null === $known || !hash_equals($known, $this->passwords->effective($address, $password))) {
            return false;
        }
        $limiter->reset();

        return true;
    }
}
