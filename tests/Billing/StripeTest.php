<?php

declare(strict_types=1);

namespace App\Tests\Billing;

use App\Billing\Stripe;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;

final class StripeTest extends TestCase
{
    public function testOnlySignedRecentEventsAreAccepted(): void
    {
        $stripe = new Stripe(new MockHttpClient(), 'sk_test_x', 'whsec_test', 'https://api.stripe.com');
        $payload = '{"type":"x"}';
        $sign = static fn (int $t, string $body, string $secret): string => 't='.$t.',v1='.hash_hmac('sha256', $t.'.'.$body, $secret);
        self::assertSame(['type' => 'x'], $stripe->event($payload, $sign(time(), $payload, 'whsec_test')));
        self::assertSame(['type' => 'x'], $stripe->event($payload, 'v1=00,'.$sign(time(), $payload, 'whsec_test')));
        self::assertNull($stripe->event($payload, $sign(time(), $payload, 'other')));
        self::assertNull($stripe->event('{"type":"y"}', $sign(time(), $payload, 'whsec_test')));
        self::assertNull($stripe->event($payload, $sign(time() - 1000, $payload, 'whsec_test')));
        self::assertNull($stripe->event($payload, ''));
        // Without a secret nothing can be checked: nothing is accepted.
        self::assertNull(new Stripe(new MockHttpClient(), 'sk', '', 'https://x')->event($payload, $sign(time(), $payload, '')));
    }
}
