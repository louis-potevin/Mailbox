<?php

declare(strict_types=1);

namespace App\Api;

use App\Repository\InstanceSettingsRepository;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\CacheStorage;

/**
 * Requests per minute and per day, for an account as a whole: creating more
 * tokens gives nothing. The limits are set in the administration.
 */
final readonly class ApiLimits
{
    public function __construct(
        private InstanceSettingsRepository $instance,
        #[Autowire(service: 'cache.rate_limiter')] private CacheItemPoolInterface $cache,
        private LockFactory $locks,
    ) {
    }

    /**
     * @return array{retry: int|null, headers: array{int, int, int, int}} seconds to wait if refused; left and reset of each window
     */
    public function consume(string $owner): array
    {
        $settings = $this->instance->current();
        $retry = null;
        $headers = [];
        foreach (['minute' => [$settings->apiPerMinute, '1 minute'], 'day' => [$settings->apiPerDay, '1 day']] as $name => [$limit, $interval]) {
            $factory = new RateLimiterFactory(['id' => 'api_'.$name.'_'.$limit, 'policy' => 'fixed_window', 'limit' => $limit, 'interval' => $interval], new CacheStorage($this->cache), $this->locks);
            // Refused by the minute, a request does not count for the day.
            $result = $factory->create($owner)->consume(null === $retry ? 1 : 0);
            $wait = max(0, $result->getRetryAfter()->getTimestamp() - time());
            if (!$result->isAccepted()) {
                $retry = max(1, $wait);
            }
            array_push($headers, $result->getRemainingTokens(), $result->isAccepted() && 0 === $wait ? ('minute' === $name ? 60 : 86400) : max(1, $wait));
        }

        return ['retry' => $retry, 'headers' => [$headers[0], $headers[1], $headers[2], $headers[3]]];
    }
}
