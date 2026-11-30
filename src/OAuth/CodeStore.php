<?php

declare(strict_types=1);

namespace App\OAuth;

use App\Security\SecretBox;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\Lock\LockFactory;

/**
 * Authorization codes: one minute, once. A second use ends what the first one
 * gave (someone saw the code).
 */
final readonly class CodeStore
{
    private const int LIFETIME = 60;

    public function __construct(
        private CacheItemPoolInterface $cacheApp,
        private LockFactory $locks,
        private SecretBox $box,
    ) {
    }

    /**
     * @param array{owner: string, client: string, name: string, redirect: string, challenge: string, scopes: list<string>, resource: string} $grant
     */
    public function create(array $grant, #[\SensitiveParameter] ?string $mailKey): string
    {
        $code = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $item = $this->cacheApp->getItem(self::key($code));
        $this->cacheApp->save($item->set($grant + ['mailKey' => null === $mailKey ? null : $this->box->sealWith('oauth-code', $code, $mailKey), 'expires' => time() + self::LIFETIME, 'used' => null])->expiresAfter(3600));

        return $code;
    }

    /**
     * @template T of array{id: string}
     *
     * @param callable(array<string, mixed>): (T|null) $exchange the grant => what was issued, null to refuse
     * @param callable(string): void                   $reused   the id of what was issued the first time
     *
     * @return T|null
     */
    public function exchange(string $code, callable $exchange, callable $reused): ?array
    {
        $lock = $this->locks->createLock(self::key($code), 30);
        $lock->acquire(true);
        try {
            $item = $this->cacheApp->getItem(self::key($code));
            $grant = $item->get();
            if (!$item->isHit() || !\is_array($grant)) {
                return null;
            }
            if (null !== $grant['used']) {
                $reused($grant['used']);

                return null;
            }
            if ($grant['expires'] < time()) {
                return null;
            }
            $grant['mailKey'] = \is_string($grant['mailKey'] ?? null) ? $this->box->openWith('oauth-code', $code, $grant['mailKey']) : null;
            $issued = $exchange($grant);
            $grant['mailKey'] = null;
            // Even a refused try uses the code up.
            $this->cacheApp->save($item->set(['used' => $issued['id'] ?? ''] + $grant)->expiresAfter(3600));

            return $issued;
        } finally {
            $lock->release();
        }
    }

    private static function key(string $code): string
    {
        return 'oauth_code.'.hash('sha256', $code);
    }
}
