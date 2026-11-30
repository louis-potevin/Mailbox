<?php

declare(strict_types=1);

namespace App\Security;

use App\Mail\Exception\InvalidCredentials;
use App\Mail\Exception\MailServerUnavailable;
use App\Mail\ImapConnector;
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

    public function __construct(
        private readonly ImapConnector $imap,
        private readonly CredentialVault $vault,
        private readonly UrlGeneratorInterface $urls,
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
                    $this->imap->connect($user->getUserIdentifier(), (string) $password)->logout();
                } catch (InvalidCredentials) {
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
        $this->vault->store($request, $response, $request->getPayload()->getString('password'));

        return $response;
    }

    protected function getLoginUrl(Request $request): string
    {
        return $this->urls->generate(self::LOGIN_ROUTE);
    }
}
