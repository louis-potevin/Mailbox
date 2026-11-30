<?php

declare(strict_types=1);

namespace App\Security\Passkey;

use App\Http\LocalUrl;
use App\Security\CredentialVault;
use App\Security\Sudo;
use App\Server\AgentException;
use App\Server\MailServerAgent;
use Scheb\TwoFactorBundle\Security\Http\Authenticator\TwoFactorAuthenticator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\Util\TargetPathTrait;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Signs in with a passkey. The device asked for a finger, a face or its code:
 * two factors at once, so no second step follows.
 */
final class PasskeyAuthenticator extends AbstractAuthenticator
{
    use TargetPathTrait;

    /** @var array<string, string|null>|null between the check and the success, in one request */
    private ?array $secrets = null;

    public function __construct(
        private readonly Passkeys $passkeys,
        private readonly MailServerAgent $agent,
        private readonly CredentialVault $vault,
        private readonly Sudo $sudo,
        private readonly UrlGeneratorInterface $urls,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function supports(Request $request): bool
    {
        return 'app_passkey_login' === $request->attributes->getString('_route') && $request->isMethod('POST');
    }

    public function authenticate(Request $request): Passport
    {
        try {
            [$passkey, $this->secrets] = $this->passkeys->check($request, $request->getPayload()->getString('credential'), $request->getPayload()->getString('prf'));
            // Suspended or deleted accounts are the mail server's to refuse.
            $accounts = $this->agent->accounts($passkey->owner, 0, 50)['accounts'];
        } catch (PasskeyException $e) {
            throw new CustomUserMessageAuthenticationException($e->getMessage(), [], 0, $e);
        } catch (AgentException $e) {
            throw new CustomUserMessageAuthenticationException('The mail server is unavailable, try again in a moment.', [], 0, $e);
        }
        if (!array_any($accounts, static fn (array $a): bool => $a['address'] === $passkey->owner && true === $a['enabled'])) {
            throw new CustomUserMessageAuthenticationException('This account is closed or suspended.');
        }

        return new SelfValidatingPassport(new UserBadge($passkey->owner));
    }

    public function createToken(Passport $passport, string $firewallName): TokenInterface
    {
        $token = parent::createToken($passport, $firewallName);
        $token->setAttribute(TwoFactorAuthenticator::FLAG_2FA_COMPLETE, true);

        return $token;
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): Response
    {
        $target = $this->getTargetPath($request->getSession(), $firewallName);
        $response = new JsonResponse(['to' => $target ?? LocalUrl::check($request->getPayload()->getString('back')) ?? $this->urls->generate('app_mailbox')]);
        $key = $this->secrets['account'] ?? null;
        $this->vault->store($request, $response, '', null === $key ? null : (string) base64_decode($key, true), $this->secrets['mail'] ?? null);
        $this->secrets = null;
        $this->sudo->grant($request);

        return $response;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        return new JsonResponse(['error' => $this->translator->trans($exception->getMessageKey())], Response::HTTP_UNAUTHORIZED);
    }
}
