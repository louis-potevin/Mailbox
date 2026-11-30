<?php

declare(strict_types=1);

namespace App\OAuth;

use App\Api\PublicUrl;
use App\Api\Scope;
use Symfony\Component\HttpFoundation\InputBag;

/**
 * What an application asks for, checked.
 */
final readonly class AuthorizationRequest
{
    /**
     * @param list<string> $scopes
     */
    private function __construct(
        public Client $client,
        public string $redirectUri,
        public string $state,
        public string $challenge,
        public array $scopes,
        public string $resource,
        /** Error to send back to the application, or null. */
        public ?string $error,
        public string $errorDescription = '',
    ) {
    }

    /**
     * @param InputBag<string>|InputBag<bool|float|int|string> $query
     *
     * @return self|null null when the answer cannot be sent anywhere safely
     */
    public static function from(InputBag $query, ClientResolver $clients, PublicUrl $url): ?self
    {
        $client = $clients->find($query->getString('client_id'));
        $redirect = $query->getString('redirect_uri');
        if (null === $client) {
            return null;
        }
        if ('' === $redirect && 1 === \count($client->redirectUris)) {
            $redirect = $client->redirectUris[0];
        }
        if (!Client::isSafeRedirect($redirect) || !$client->allows($redirect)) {
            return null;
        }
        $asked = preg_split('/ +/', trim($query->getString('scope')), -1, \PREG_SPLIT_NO_EMPTY) ?: [];
        $scopes = [] === $asked ? [Scope::MailRead->value] : Scope::filter($asked);
        $resource = rtrim($query->getString('resource'), '/') ?: $url->mcp();
        $challenge = $query->getString('code_challenge');
        [$error, $description] = match (true) {
            'code' !== $query->getString('response_type') => ['unsupported_response_type', 'Only "code" is supported.'],
            'S256' !== $query->getString('code_challenge_method') || 1 !== preg_match('/^[A-Za-z0-9_-]{43}$/', $challenge) => ['invalid_request', 'PKCE with S256 is required.'],
            [] === $scopes => ['invalid_scope', 'Unknown scope.'],
            !\in_array($resource, [$url->base(), $url->mcp(), $url->api()], true) => ['invalid_target', 'Unknown resource.'],
            default => [null, ''],
        };

        return new self($client, $redirect, mb_substr($query->getString('state'), 0, 2000), $challenge, $scopes, $resource, $error, $description);
    }

    /**
     * @param array<string, string> $parameters
     */
    public function answer(array $parameters, string $issuer): string
    {
        $parameters += array_filter(['state' => $this->state], static fn (string $v): bool => '' !== $v) + ['iss' => $issuer];

        return $this->redirectUri.(str_contains($this->redirectUri, '?') ? '&' : '?').http_build_query($parameters, '', '&', \PHP_QUERY_RFC3986);
    }
}
