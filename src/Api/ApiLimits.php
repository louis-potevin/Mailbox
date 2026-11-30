<?php

declare(strict_types=1);

namespace App\Api;

use App\Billing\Plans;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\CacheStorage;

/**
 * Requests per minute, hour, day and month, for an account as a whole:
 * creating more tokens gives nothing. Set by plan, in the administration.
 */
final readonly class ApiLimits
{
    public function __construct(
        private Plans $plans,
        #[Autowire(service: 'cache.rate_limiter')] private CacheItemPoolInterface $cache,
        private LockFactory $locks,
    ) {
    }

    /**
     * @return array{retry: int|null, policy: string, left: string} seconds to wait if refused; headers
     */
    public function consume(string $owner): array
    {
        $retry = null;
        $policy = $left = [];
        $windows = ['minute' => 60, 'hour' => 3600, 'day' => 86400, 'month' => 2592000];
        foreach ($this->plans->apiRates($owner) as $name => $limit) {
            $seconds = $windows[$name];
            if (0 === $limit) {
                $retry = $seconds;
                $policy[] = \sprintf('"%s";q=0;w=%d', $name, $seconds);
                $left[] = \sprintf('"%s";r=0;t=%d', $name, $seconds);
                continue;
            }
            $factory = new RateLimiterFactory(['id' => 'api_'.$name.'_'.$limit, 'policy' => 'fixed_window', 'limit' => $limit, 'interval' => $seconds.' seconds'], new CacheStorage($this->cache), $this->locks);
            // Refused by one window, a request does not count for the longer ones.
            $result = $factory->create($owner)->consume(null === $retry ? 1 : 0);
            $wait = max(0, $result->getRetryAfter()->getTimestamp() - time());
            if (!$result->isAccepted()) {
                $retry = max($retry ?? 1, $wait);
            }
            $policy[] = \sprintf('"%s";q=%d;w=%d', $name, $limit, $seconds);
            $left[] = \sprintf('"%s";r=%d;t=%d', $name, $result->getRemainingTokens(), $result->isAccepted() && 0 === $wait ? $seconds : max(1, $wait));
        }

        return ['retry' => $retry, 'policy' => implode(',', $policy), 'left' => implode(',', $left)];
    }

    /**
     * Without counting one.
     *
     * @return array<string, array{limit: int, used: int}>
     */
    public function usage(string $owner): array
    {
        $usage = [];
        $windows = ['minute' => 60, 'hour' => 3600, 'day' => 86400, 'month' => 2592000];
        foreach ($this->plans->apiRates($owner) as $name => $limit) {
            $factory = new RateLimiterFactory(['id' => 'api_'.$name.'_'.$limit, 'policy' => 'fixed_window', 'limit' => max(1, $limit), 'interval' => $windows[$name].' seconds'], new CacheStorage($this->cache), $this->locks);
            $usage[$name] = ['limit' => $limit, 'used' => 0 === $limit ? 0 : max(0, $limit - $factory->create($owner)->consume(0)->getRemainingTokens())];
        }

        return $usage;
    }
}
