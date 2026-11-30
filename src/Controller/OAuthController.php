<?php

declare(strict_types=1);

namespace App\Controller;

use App\Api\PublicUrl;
use App\Api\Scope;
use App\Api\TokenManager;
use App\OAuth\AuthorizationRequest;
use App\OAuth\ClientResolver;
use App\OAuth\CodeStore;
use App\Repository\InstanceSettingsRepository;
use App\Security\ContentSecurityPolicy;
use App\Security\MailKey;
use App\Security\MailUser;
use App\Security\RequiresSudo;
use App\Server\AgentException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\InputBag;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

/**
 * OAuth 2.1 for applications: authorization code with PKCE, public clients,
 * rotating refresh tokens, bound to a resource.
 */
final class OAuthController extends AbstractController
{
    public function __construct(
        private readonly ClientResolver $clients,
        private readonly CodeStore $codes,
        private readonly TokenManager $tokens,
        private readonly PublicUrl $url,
        private readonly InstanceSettingsRepository $instance,
        #[Target('oauth')] private readonly RateLimiterFactoryInterface $limiter,
    ) {
    }

    // ---- Discovery

    #[Route('/.well-known/oauth-protected-resource', name: 'oauth_resource', methods: ['GET'])]
    #[Route('/.well-known/oauth-protected-resource/mcp', name: 'oauth_resource_mcp', methods: ['GET'])]
    #[Route('/.well-known/oauth-protected-resource/api/v1', name: 'oauth_resource_api', methods: ['GET'])]
    public function resource(Request $request): JsonResponse
    {
        $path = substr($request->getPathInfo(), \strlen('/.well-known/oauth-protected-resource'));

        return $this->json([
            'resource' => $this->url->base().$path,
            'resource_name' => $this->instance->current()->name,
            'resource_documentation' => $this->url->base().'/docs/api',
            'authorization_servers' => [$this->url->base()],
            'scopes_supported' => Scope::all(),
            'bearer_methods_supported' => ['header'],
        ], headers: self::OPEN);
    }

    #[Route('/.well-known/oauth-authorization-server', name: 'oauth_metadata', methods: ['GET'])]
    public function metadata(): JsonResponse
    {
        $base = $this->url->base();

        return $this->json([
            'issuer' => $base,
            'authorization_endpoint' => $base.'/oauth/authorize',
            'token_endpoint' => $base.'/oauth/token',
            'revocation_endpoint' => $base.'/oauth/revoke',
            'registration_endpoint' => $base.'/oauth/register',
            'scopes_supported' => Scope::all(),
            'response_types_supported' => ['code'],
            'response_modes_supported' => ['query'],
            'grant_types_supported' => ['authorization_code', 'refresh_token'],
            'code_challenge_methods_supported' => ['S256'],
            'token_endpoint_auth_methods_supported' => ['none'],
            'revocation_endpoint_auth_methods_supported' => ['none'],
            'authorization_response_iss_parameter_supported' => true,
            'client_id_metadata_document_supported' => true,
            'service_documentation' => $base.'/docs/api',
        ], headers: self::OPEN);
    }

    // ---- Consent

    #[Route('/oauth/authorize', name: 'oauth_authorize', methods: ['GET'])]
    #[RequiresSudo]
    public function authorize(Request $request, #[CurrentUser] MailUser $user): Response
    {
        $asked = $this->asked($request->query);
        if (null === $asked) {
            return $this->render('security/oauth_error.html.twig', [], new Response(status: 400));
        }
        if (null !== $asked->error) {
            return new RedirectResponse($asked->answer(['error' => $asked->error, 'error_description' => $asked->errorDescription], $this->url->base()));
        }
        // The form's answer leads to the application.
        $request->attributes->set(ContentSecurityPolicy::FORM_ACTION, self::origin($asked->redirectUri));

        return $this->render('security/oauth.html.twig', [
            'asked' => $asked,
            'address' => $user->getAddress(),
            'scopes' => array_map(static fn (string $s): ?Scope => Scope::tryFrom($s), $asked->scopes),
            'destination' => self::destination($asked),
            'local' => str_starts_with($asked->redirectUri, 'http://'),
            'query' => $request->query->all(),
        ], new Response(headers: ['Cache-Control' => 'no-store']));
    }

    #[Route('/oauth/authorize', name: 'oauth_decide', methods: ['POST'])]
    #[RequiresSudo]
    #[IsCsrfTokenValid('oauth')]
    public function decide(Request $request, #[CurrentUser] MailUser $user, MailKey $mailKey): Response
    {
        $p = $request->getPayload();
        $asked = $this->asked($p);
        if (null === $asked || null !== $asked->error) {
            return $this->render('security/oauth_error.html.twig', [], new Response(status: 400));
        }
        // The user may have removed some.
        $scopes = array_values(array_intersect($asked->scopes, Scope::filter($p->all('granted'))));
        if ('allow' !== $p->getString('decision') || [] === $scopes) {
            return new RedirectResponse($asked->answer(['error' => 'access_denied'], $this->url->base()));
        }
        $code = $this->codes->create([
            'owner' => $user->getAddress(), 'client' => $asked->client->id, 'name' => $asked->client->name, 'redirect' => $p->getString('redirect_uri'),
            'challenge' => $asked->challenge, 'scopes' => $scopes, 'resource' => $asked->resource,
        ], $mailKey->current());

        return new RedirectResponse($asked->answer(['code' => $code], $this->url->base()), 303, ['Referrer-Policy' => 'no-referrer']);
    }

    // ---- Tokens

    #[Route('/oauth/token', name: 'oauth_token', methods: ['POST'])]
    public function token(Request $request): JsonResponse
    {
        $p = $request->request;
        if (null !== $limited = $this->limited($request)) {
            return $limited;
        }
        $client = $p->getString('client_id');
        try {
            return match ($p->getString('grant_type')) {
                'authorization_code' => $this->exchange($p, $client),
                'refresh_token' => $this->refresh($p, $client),
                default => $this->error('unsupported_grant_type'),
            };
        } catch (AgentException) {
            return $this->error('temporarily_unavailable', 'The mail server is unavailable.', 503);
        }
    }

    #[Route('/oauth/revoke', name: 'oauth_revoke', methods: ['POST'])]
    public function revoke(Request $request): JsonResponse
    {
        if (null !== $limited = $this->limited($request)) {
            return $limited;
        }
        $token = $request->request->getString('token');
        if (TokenManager::isWellFormed($token)) {
            try {
                $this->tokens->revokeByToken($token);
            } catch (AgentException) {
                return $this->error('temporarily_unavailable', 'The mail server is unavailable.', 503);
            }
        }

        // Also when it was not known (RFC 7009).
        return $this->json(new \stdClass(), headers: self::OPEN);
    }

    #[Route('/oauth/register', name: 'oauth_register', methods: ['POST'])]
    public function register(Request $request): JsonResponse
    {
        if (null !== $limited = $this->limited($request)) {
            return $limited;
        }
        $data = \strlen($request->getContent()) <= 16384 ? json_decode($request->getContent(), true, 8) : null;
        // Asked for a secret, public clients get none.
        $client = \is_array($data) ? $this->clients->register(['token_endpoint_auth_method' => 'none'] + $data) : null;
        if (null === $client) {
            return $this->error('invalid_client_metadata', 'redirect_uris: HTTPS, loopback, or an application scheme.');
        }

        return $this->json([
            'client_id' => $client->id,
            'client_name' => $client->name,
            'redirect_uris' => $client->redirectUris,
            'grant_types' => ['authorization_code', 'refresh_token'],
            'response_types' => ['code'],
            'token_endpoint_auth_method' => 'none',
        ], 201, self::OPEN);
    }

    // --------------------------------------------------------------------------------

    private const array OPEN = ['Access-Control-Allow-Origin' => '*', 'Cache-Control' => 'no-store'];

    /**
     * @param InputBag<bool|float|int|string> $p
     */
    private function exchange(InputBag $p, string $client): JsonResponse
    {
        $issued = $this->codes->exchange($p->getString('code'), function (array $grant) use ($p, $client): ?array {
            $verifier = $p->getString('code_verifier');
            $resource = rtrim($p->getString('resource'), '/');
            if ($grant['client'] !== $client || $grant['redirect'] !== $p->getString('redirect_uri')
                || 1 !== preg_match('/^[A-Za-z0-9._~-]{43,128}$/', $verifier)
                || !hash_equals($grant['challenge'], rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='))
                || ('' !== $resource && $resource !== $grant['resource'])) {
                return null;
            }

            return $this->tokens->connect($grant['owner'], $grant['name'], $client, $grant['scopes'], $grant['resource'], $grant['mailKey']) + ['scopes' => $grant['scopes']];
        }, fn (string $id) => $this->tokens->revokeById($id));

        return null === $issued ? $this->error('invalid_grant') : $this->issued($issued);
    }

    /**
     * @param InputBag<bool|float|int|string> $p
     */
    private function refresh(InputBag $p, string $client): JsonResponse
    {
        $refresh = $p->getString('refresh_token');
        $scope = trim($p->getString('scope'));
        $issued = TokenManager::isWellFormed($refresh) ? $this->tokens->refresh($refresh, $client, '' === $scope ? null : Scope::filter(explode(' ', $scope))) : null;

        return null === $issued ? $this->error('invalid_grant') : $this->issued($issued);
    }

    /**
     * @param array{access: string, refresh: string, scopes: list<string>} $issued
     */
    private function issued(array $issued): JsonResponse
    {
        return $this->json([
            'access_token' => $issued['access'],
            'token_type' => 'Bearer',
            'expires_in' => TokenManager::ACCESS_LIFETIME,
            'refresh_token' => $issued['refresh'],
            'scope' => implode(' ', $issued['scopes']),
        ], headers: self::OPEN);
    }

    private function error(string $error, string $description = '', int $status = 400): JsonResponse
    {
        return $this->json(array_filter(['error' => $error, 'error_description' => $description], static fn (string $v): bool => '' !== $v), $status, self::OPEN);
    }

    private function limited(Request $request): ?JsonResponse
    {
        if (!$this->instance->current()->apiEnabled || !$this->tokens->isAvailable()) {
            return $this->error('temporarily_unavailable', 'The API is turned off on this service.', 503);
        }

        return $this->limiter->create((string) $request->getClientIp())->consume()->isAccepted() ? null
            : $this->json(['error' => 'temporarily_unavailable', 'error_description' => 'Too many requests.'], 429, self::OPEN + ['Retry-After' => '600']);
    }

    /**
     * @param InputBag<string>|InputBag<bool|float|int|string> $input
     */
    private function asked(InputBag $input): ?AuthorizationRequest
    {
        return $this->instance->current()->apiEnabled && $this->tokens->isAvailable() ? AuthorizationRequest::from($input, $this->clients, $this->url) : null;
    }

    private static function origin(string $uri): string
    {
        $parts = parse_url($uri);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));

        return isset($parts['host']) && \in_array($scheme, ['http', 'https'], true) ? $scheme.'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '') : $scheme.':';
    }

    /** What proves who asks: the site of its description, or where the answer goes. */
    private static function destination(AuthorizationRequest $asked): string
    {
        $host = ClientResolver::isMetadataUrl($asked->client->id) ? parse_url($asked->client->id, \PHP_URL_HOST) : parse_url($asked->redirectUri, \PHP_URL_HOST);

        return \is_string($host) ? $host : (string) parse_url($asked->redirectUri, \PHP_URL_SCHEME).'://';
    }
}
