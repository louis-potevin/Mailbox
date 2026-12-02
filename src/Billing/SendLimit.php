<?php

declare(strict_types=1);

namespace App\Billing;

use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\CacheStorage;

/** Messages sent per hour, by the account's plan. */
final readonly class SendLimit
{
    public function __construct(
        private Plans $plans,
        #[Autowire(service: 'cache.rate_limiter')] private CacheItemPoolInterface $cache,
        private LockFactory $locks,
    ) {
    }

    /**
     * Counts one message, and one more for every 25 recipients beyond the
     * first; false beyond the limit. Other mailboxes of an account count together.
     */
    public function allows(string $owner, int $recipients = 1): bool
    {
        $owner = mb_strtolower(strtok($owner, '#') ?: $owner);
        $limit = $this->plans->sendPerHour($owner);
        $factory = new RateLimiterFactory(['id' => 'send_'.$limit, 'policy' => 'sliding_window', 'limit' => $limit, 'interval' => '1 hour'], new CacheStorage($this->cache), $this->locks);

        return $factory->create($owner)->consume(min($limit, 1 + intdiv(max(1, $recipients) - 1, 25)))->isAccepted();
    }
}
