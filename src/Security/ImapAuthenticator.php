<?php

declare(strict_types=1);

namespace App\Security;

use App\Mail\Exception\InvalidCredentials;
use App\Mail\Exception\MailServerUnavailable;
use App\Mail\ImapConnector;
use App\Repository\TwoFactorRepository;
use App\Server\MailServerAgent;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Authenticator\AbstractLoginFormAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\CsrfTokenBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\CustomCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\SecurityRequestAttributes;
use Symfony\Component\Security\Http\Util\TargetPathTrait;

/**
 * Signs users in with their mail address and password: the mail server
 * checks them by accepting (or refusing) an IMAP login.
 */
final class ImapAuthenticator extends AbstractLoginFormAuthenticator
{
    use TargetPathTrait;

    public const string LOGIN_ROUTE = 'app_login';

    /** Between the check and the success, in one request. */
    private ?string $accepted = null;

    public function __construct(
        private readonly ImapConnector $imap,
        private readonly CredentialVault $vault,
        private readonly MailPassword $passwords,
        private readonly TwoFactorRepository $twoFactor,
        private readonly Sudo $sudo,
        private readonly AccountKeys $keys,
        private readonly UrlGeneratorInterface $urls,
        private readonly MailServerAgent $agent,
    ) {
    }

    public function authenticate(Request $request): Passport
    {
        $address = mb_strtolower(trim($request->getPayload()->getString('address')));
        $password = $request->getPayload()->getString('password');
        $request->getSession()->set(SecurityRequestAttributes::LAST_USERNAME, $address);

        return new Passport(
            new UserBadge($address),
            new CustomCredentials(function (#[\SensitiveParameter] mixed $password, UserInterface $user): bool {
                try {
                    $this->accepted = $this->check($user->getUserIdentifier(), (string) $password);
                } catch (InvalidCredentials) {
                    if ($this->agent->isSuspended($user->getUserIdentifier(), (string) $password)) {
                        throw new CustomUserMessageAuthenticationException('This account is suspended. Write to the administrator of this server to know why.');
                    }
                    throw new BadCredentialsException();
                } catch (MailServerUnavailable) {
                    throw new CustomUserMessageAuthenticationException('The mail server is unavailable, try again in a moment.');
                }

                return true;
            }, $password),
            [new CsrfTokenBadge('authenticate', $request->getPayload()->getString('_csrf_token'))],
        );
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): RedirectResponse
    {
        $target = $this->getTargetPath($request->getSession(), $firewallName) ?? $this->urls->generate('app_mailbox');
        $response = new RedirectResponse($target);
        // What the mail server accepted: not always what was typed (MailPassword).
        $password = $this->accepted ?? throw new \LogicException('Not checked.');
        $this->vault->store($request, $response, $password, $this->keys->open($token->getUserIdentifier(), $password), $this->mailKey($request, $token->getUserIdentifier(), $password));
        $this->accepted = null;
        $this->sudo->grant($request);

        return $response;
    }

    /** The key of the messages; without it, only unlocking them is offered. */
    private function mailKey(Request $request, string $address, #[\SensitiveParameter] string $password): ?string
    {
        if (!$this->agent->isConfigured()) {
            return null;
        }
        $key = $this->agent->openMailKey($address, $password);
        if (null === $key) {
            $request->getSession()->set(MailKey::LOCKED, true);
        }

        return $key;
    }

    /**
     * The password as the mail server wants it. If an administrator reset it
     * on the server directly, it is put back in its protected form.
     *
     * @throws InvalidCredentials
     */
    private function check(string $address, #[\SensitiveParameter] string $password): string
    {
        $settings = $this->twoFactor->forOwner($address);
        $expected = $this->passwords->effective($address, $password);
        try {
            $this->imap->connect($address, $expected)->logout();

            return $expected;
        } catch (InvalidCredentials $e) {
            if (true !== $settings?->derivedPassword) {
                throw $e;
            }
            $this->imap->connect($address, $password)->logout();
            $this->agent->setServerPassword($address, $expected);

            return $expected;
        }
    }

    protected function getLoginUrl(Request $request): string
    {
        return $this->urls->generate(self::LOGIN_ROUTE);
    }
}
