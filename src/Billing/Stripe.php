<?php

declare(strict_types=1);

namespace App\Billing;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * The few calls to Stripe that are needed. Cards are typed on Stripe's pages:
 * no card number ever reaches this application.
 */
final readonly class Stripe
{
    private const string VERSION = '2026-03-25.dahlia';
    private const int TOLERANCE = 300;

    public function __construct(
        private HttpClientInterface $http,
        #[Autowire(env: 'STRIPE_SECRET_KEY'), \SensitiveParameter] private string $key,
        #[Autowire(env: 'STRIPE_WEBHOOK_SECRET'), \SensitiveParameter] private string $webhookSecret,
        #[Autowire(env: 'STRIPE_API_URL')] private string $url,
    ) {
    }

    public function isConfigured(): bool
    {
        return '' !== $this->key;
    }

    /** Test keys take no money: the pages say so. */
    public function isTest(): bool
    {
        return str_contains($this->key, '_test_');
    }

    /**
     * @param array<string, mixed> $parameters
     *
     * @return array<string, mixed>
     */
    public function post(string $path, array $parameters, string $idempotencyKey = ''): array
    {
        return $this->call('POST', $path, $parameters, $idempotencyKey);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $path): array
    {
        return $this->call('GET', $path, [], '');
    }

    /**
     * An event, if it really comes from Stripe.
     *
     * @return array<string, mixed>|null
     */
    public function event(string $payload, string $signature): ?array
    {
        if ('' === $this->webhookSecret) {
            return null;
        }
        $time = 0;
        $valid = false;
        foreach (explode(',', $signature) as $part) {
            [$name, $value] = explode('=', trim($part), 2) + ['', ''];
            if ('t' === $name) {
                $time = (int) $value;
            }
        }
        $expected = hash_hmac('sha256', $time.'.'.$payload, $this->webhookSecret);
        foreach (explode(',', $signature) as $part) {
            [$name, $value] = explode('=', trim($part), 2) + ['', ''];
            $valid = $valid || ('v1' === $name && hash_equals($expected, $value));
        }
        if (!$valid || abs(time() - $time) > self::TOLERANCE) {
            return null;
        }
        $event = json_decode($payload, true);

        return \is_array($event) ? $event : null;
    }

    /**
     * @param array<string, mixed> $parameters
     *
     * @return array<string, mixed>
     */
    private function call(string $method, string $path, array $parameters, string $idempotencyKey): array
    {
        if (!$this->isConfigured()) {
            throw new StripeException('Payment is not available.');
        }
        try {
            $response = $this->http->request($method, rtrim($this->url, '/').$path, [
                'auth_bearer' => $this->key,
                'headers' => ['Stripe-Version' => self::VERSION] + ('' === $idempotencyKey ? [] : ['Idempotency-Key' => $idempotencyKey]),
                'body' => $parameters,
                'timeout' => 20,
            ]);
            $data = $response->toArray(false);
            if ($response->getStatusCode() >= 400) {
                throw new StripeException((string) ($data['error']['message'] ?? 'Payment failed.'));
            }

            return $data;
        } catch (ExceptionInterface $e) {
            throw new StripeException('The payment service does not answer. Try again in a moment.', 0, $e);
        }
    }
}
