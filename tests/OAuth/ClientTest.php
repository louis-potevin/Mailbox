<?php

declare(strict_types=1);

namespace App\Tests\OAuth;

use App\OAuth\Client;
use App\OAuth\ClientResolver;
use App\Security\SecretBox;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class ClientTest extends TestCase
{
    #[TestWith(['https://app.example/cb', true])]
    #[TestWith(['http://127.0.0.1:3000/cb', true])]
    #[TestWith(['http://localhost/cb', true])]
    #[TestWith(['cursor://anysphere/cb', true])]
    #[TestWith(['http://app.example/cb', false])]
    #[TestWith(['http://127.0.0.1.evil.example/cb', false])]
    #[TestWith(['http://user@127.0.0.1/cb', false])]
    #[TestWith(['javascript:alert(1)', false])]
    #[TestWith(['JavaScript:alert(1)', false])]
    #[TestWith(['data:text/html,x', false])]
    #[TestWith(['https://app.example/cb#x', false])]
    #[TestWith(["https://app.example/cb\r\nX: y", false])]
    #[TestWith(['//evil.example', false])]
    #[TestWith(['', false])]
    public function testRedirects(string $uri, bool $safe): void
    {
        self::assertSame($safe, Client::isSafeRedirect($uri));
    }

    public function testRedirectsMustBeDeclared(): void
    {
        $client = new Client('c', 'C', ['https://app.example/cb', 'http://127.0.0.1:1234/cb']);
        self::assertTrue($client->allows('https://app.example/cb'));
        self::assertTrue($client->allows('http://127.0.0.1:60000/cb'));
        foreach (['https://app.example/cb/', 'https://app.example/cb?x=1', 'https://app.example:444/cb', 'http://127.0.0.1:60000/other', 'http://localhost:1234/cb', 'https://evil.example/cb'] as $uri) {
            self::assertFalse($client->allows($uri), $uri);
        }
    }

    #[TestWith(['https://app.example/client.json', true])]
    #[TestWith(['https://app.example', false])]
    #[TestWith(['https://app.example/', false])]
    #[TestWith(['http://app.example/client.json', false])]
    #[TestWith(['https://app.example/../x', false])]
    #[TestWith(['https://app.example/c#f', false])]
    #[TestWith(['https://u:p@app.example/c', false])]
    public function testMetadataAddresses(string $id, bool $valid): void
    {
        self::assertSame($valid, ClientResolver::isMetadataUrl($id));
    }

    public function testMetadataDocuments(): void
    {
        $url = 'https://app.example/client.json';
        $good = ['client_id' => $url, 'client_name' => "My\n App", 'redirect_uris' => ['https://app.example/cb']];
        self::assertSame('My App', $this->resolver(json_encode($good))->find($url)?->name);
        self::assertNull($this->resolver(json_encode(['client_id' => 'https://other.example/c'] + $good))->find($url), 'another identifier');
        self::assertNull($this->resolver(json_encode(['redirect_uris' => ['javascript:x']] + $good))->find($url));
        self::assertNull($this->resolver(json_encode(['token_endpoint_auth_method' => 'client_secret_basic'] + $good))->find($url));
        self::assertNull($this->resolver('not json')->find($url));
        self::assertNull($this->resolver(str_repeat('x', 20000))->find($url), 'too long');
        self::assertNull($this->resolver(json_encode($good), 302)->find($url));
    }

    public function testOurOwnNetworkIsNotReached(): void
    {
        $called = false;
        $http = new MockHttpClient(static function () use (&$called): MockResponse {
            $called = true;

            return new MockResponse('{}');
        });
        self::assertNull(new ClientResolver($http, new ArrayAdapter(), new SecretBox(str_repeat('k', 32)))->find('https://127.0.0.1/client.json'));
        self::assertFalse($called);
    }

    public function testRegisteredClientsCarryTheirSignedDescription(): void
    {
        $resolver = $this->resolver('');
        $client = $resolver->register(['client_name' => 'App', 'redirect_uris' => ['http://localhost:1/cb']]);
        self::assertNotNull($client);
        self::assertSame(['http://localhost:1/cb'], $resolver->find($client->id)?->redirectUris);
        self::assertNull($resolver->find(substr($client->id, 0, -3).'AAA'));
        self::assertNull($resolver->register(['client_name' => 'App', 'redirect_uris' => []]));
    }

    private function resolver(string|false $body, int $status = 200): ClientResolver
    {
        return new ClientResolver(new MockHttpClient(new MockResponse((string) $body, ['http_code' => $status])), new ArrayAdapter(), new SecretBox(str_repeat('k', 32)), true);
    }
}
