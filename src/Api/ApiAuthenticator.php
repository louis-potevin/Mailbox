<?php

declare(strict_types=1);

namespace App\Api;

use App\Billing\Plans;
use App\Entity\ApiToken;
use App\Repository\AccountDeletionRepository;
use App\Repository\ApiTokenRepository;
use App\Repository\InstanceSettingsRepository;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\Authenticator\Token\PostAuthenticationToken;

/**
 * Signs programs in with the token of the Authorization header. No session,
 * no cookie: nothing a web page could make a browser send.
 */
final class ApiAuthenticator extends AbstractAuthenticator
{
    public function __construct(
        private readonly ApiTokenRepository $tokens,
        private readonly TokenManager $manager,
        private readonly AccountDeletionRepository $deletions,
        private readonly InstanceSettingsRepository $instance,
        private readonly PublicUrl $url,
        private readonly Plans $plans,
        #[Target('api_failure')] private readonly RateLimiterFactoryInterface $failures,
    ) {
    }

    public function supports(Request $request): bool
    {
        // Preflights carry no token (see ApiListener).
        return !$request->isMethod('OPTIONS');
    }

    public function authenticate(Request $request): Passport
    {
        if (!$this->instance->current()->apiEnabled) {
            throw new CustomUserMessageAuthenticationException('The API is turned off on this service.');
        }
        $header = (string) $request->headers->get('Authorization');
        if ('' === $header) {
            throw new CustomUserMessageAuthenticationException('A token is required: Authorization: Bearer <token>.', code: 1);
        }
        $value = 1 === preg_match('/^Bearer +(\S+)$/i', $header, $m) ? $m[1] : '';
        $token = TokenManager::isWellFormed($value) ? $this->tokens->byToken($value) : null;
        $password = null === $token ? null : $this->manager->password($token, $value);
        if (null === $token || null === $password || $token->isExpired() || !$this->isForHere($token, $request)) {
            // They cannot be guessed; this spares the server.
            if (!$this->failures->create((string) $request->getClientIp())->consume()->isAccepted()) {
                throw new CustomUserMessageAuthenticationException('Too many wrong tokens from this address. Try again later.', code: 429);
            }
            throw new CustomUserMessageAuthenticationException('This token is not valid, or has expired.');
        }
        if (!$this->plans->api($token->owner)) {
            throw new CustomUserMessageAuthenticationException('The plan of this account does not include the API.');
        }
        if (null !== $this->deletions->forOwner($token->owner)) {
            throw new CustomUserMessageAuthenticationException('This account is being deleted.');
        }
        $request->attributes->set(ApiUser::ATTRIBUTE, new ApiUser($token, new \SensitiveParameterValue($password)));
        $this->manager->touch($token, (string) $request->getClientIp());

        return new SelfValidatingPassport(new UserBadge($token->owner));
    }

    /** Only the scopes of the token: never the user's own roles. */
    public function createToken(Passport $passport, string $firewallName): TokenInterface
    {
        return new PostAuthenticationToken($passport->getUser(), $firewallName, ['ROLE_API']);
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        $limited = 429 === $exception->getCode();
        $detail = strtr($exception->getMessageKey(), $exception->getMessageData());
        $challenge = \sprintf('Bearer resource_metadata="%s/.well-known/oauth-protected-resource%s", scope="%s"', $this->url->base(), '/mcp' === $request->getPathInfo() ? '/mcp' : '', Scope::MailRead->value);
        // A request without any token is not an error of the token (RFC 6750).
        if (1 !== $exception->getCode()) {
            $challenge .= ', error="invalid_token", error_description="'.str_replace(['"', '\\'], '', $detail).'"';
        }

        return new JsonResponse(
            ['type' => $this->url->base().'/docs/api/errors#'.($limited ? 'rate-limited' : 'unauthorized'), 'title' => $limited ? 'Too Many Requests' : 'Unauthorized', 'status' => $limited ? 429 : 401, 'detail' => $detail],
            $limited ? 429 : 401,
            ['Content-Type' => 'application/problem+json', 'Cache-Control' => 'no-store'] + ($limited ? ['Retry-After' => '600'] : ['WWW-Authenticate' => $challenge]),
        );
    }

    /** Tokens of connected applications only work where they were asked for. */
    private function isForHere(ApiToken $token, Request $request): bool
    {
        if (null === $token->resource || $token->resource === $this->url->base()) {
            return true;
        }

        return $token->resource === ('/mcp' === $request->getPathInfo() ? $this->url->mcp() : $this->url->api());
    }
}
