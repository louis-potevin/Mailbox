<?php

declare(strict_types=1);

namespace App\OAuth;

use App\Security\SecretBox;
use Symfony\Component\HttpClient\NoPrivateNetworkHttpClient;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Finds applications by their identifier: an HTTPS address that describes
 * them (Client ID Metadata Documents), or one given by registration, which
 * holds the description itself, signed: nothing is stored.
 */
final readonly class ClientResolver
{
    private const string PREFIX = 'mbx_client_';
    private const int MAX_BYTES = 16384;

    private HttpClientInterface $http;

    public function __construct(
        HttpClientInterface $http,
        private CacheInterface $cache,
        private SecretBox $box,
        bool $allowPrivateNetworks = false,
    ) {
        // The address comes from anyone: it must not reach our own network.
        $this->http = $allowPrivateNetworks ? $http : new NoPrivateNetworkHttpClient($http);
    }

    public function find(string $id): ?Client
    {
        if (str_starts_with($id, self::PREFIX)) {
            $json = $this->box->open('oauth-client', substr($id, \strlen(self::PREFIX)));
            $data = null === $json ? null : json_decode($json, true);

            return \is_array($data) ? self::build($id, $data) : null;
        }
        if (!self::isMetadataUrl($id)) {
            return null;
        }
        $data = $this->cache->get('oauth_client.'.hash('sha256', $id), function (ItemInterface $item) use ($id): ?array {
            $data = $this->fetch($id);
            // A wrong answer is asked again soon, a right one later.
            $item->expiresAfter(null === $data ? 30 : 3600);

            return $data;
        });

        return \is_array($data) && ($data['client_id'] ?? null) === $id ? self::build($id, $data) : null;
    }

    /**
     * Dynamic registration (RFC 7591), for applications without a metadata
     * document.
     *
     * @param array<mixed> $metadata
     */
    public function register(array $metadata): ?Client
    {
        $client = self::build('', $metadata);
        if (null === $client) {
            return null;
        }
        $id = self::PREFIX.$this->box->seal('oauth-client', (string) json_encode(['client_name' => $client->name, 'redirect_uris' => $client->redirectUris]));

        return new Client($id, $client->name, $client->redirectUris);
    }

    public static function isMetadataUrl(string $id): bool
    {
        $parts = parse_url($id);

        return false !== $parts && 'https' === ($parts['scheme'] ?? '') && '' !== ($parts['host'] ?? '') && \strlen($parts['path'] ?? '') > 1
            && !isset($parts['fragment'], $parts['user']) && !isset($parts['user']) && !isset($parts['pass']) && !isset($parts['fragment'])
            && \strlen($id) <= 500 && 1 !== preg_match('~[\x00-\x20\x7f\\\\]|/\.{1,2}(/|$)~', $id);
    }

    /**
     * @return array<mixed>|null
     */
    private function fetch(string $url): ?array
    {
        try {
            $response = $this->http->request('GET', $url, ['max_redirects' => 0, 'timeout' => 4, 'max_duration' => 6, 'headers' => ['Accept' => 'application/json'], 'buffer' => false]);
            if (200 !== $response->getStatusCode()) {
                return null;
            }
            $body = '';
            foreach ($this->http->stream($response) as $chunk) {
                $body .= $chunk->getContent();
                if (\strlen($body) > self::MAX_BYTES) {
                    $response->cancel();

                    return null;
                }
            }
        } catch (ExceptionInterface) {
            return null;
        }
        $data = json_decode($body, true, 8);

        return \is_array($data) ? $data : null;
    }

    /**
     * @param array<mixed> $data
     */
    private static function build(string $id, array $data): ?Client
    {
        $uris = $data['redirect_uris'] ?? null;
        if (!\is_array($uris) || [] === $uris || \count($uris) > 20) {
            return null;
        }
        foreach ($uris as $uri) {
            if (!\is_string($uri) || !Client::isSafeRedirect($uri)) {
                return null;
            }
        }
        // Only public clients: they prove themselves with PKCE.
        if (!\in_array($data['token_endpoint_auth_method'] ?? 'none', ['none', null], true)) {
            return null;
        }
        $name = \is_string($data['client_name'] ?? null) ? trim((string) preg_replace('/[\p{C}\s]+/u', ' ', mb_scrub($data['client_name']))) : '';

        return new Client($id, mb_substr($name, 0, 60) ?: 'Unnamed application', array_values($uris));
    }
}
