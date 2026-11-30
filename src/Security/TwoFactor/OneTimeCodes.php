<?php

declare(strict_types=1);

namespace App\Security\TwoFactor;

use App\Security\SecretBox;
use Psr\Cache\CacheItemPoolInterface;

/**
 * Codes sent by mail or SMS: six digits, valid ten minutes, once, five tries.
 */
final readonly class OneTimeCodes
{
    private const int LIFETIME = 600;
    private const int TRIES = 5;

    public function __construct(
        private CacheItemPoolInterface $cacheApp,
        private SecretBox $box,
    ) {
    }

    /**
     * @param string $subject what the code proves, e.g. "login:sms:alice@example.org"
     */
    public function create(string $subject): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', \STR_PAD_LEFT);
        $item = $this->cacheApp->getItem($this->key($subject));
        $this->cacheApp->save($item->set(['digest' => $this->box->digest('one-time-code', $subject."\0".$code), 'tries' => 0, 'expires' => time() + self::LIFETIME])->expiresAfter(self::LIFETIME));

        return $code;
    }

    public function verify(string $subject, #[\SensitiveParameter] string $code): bool
    {
        $item = $this->cacheApp->getItem($this->key($subject));
        $stored = $item->get();
        if (!$item->isHit() || !\is_array($stored) || $stored['expires'] < time() || $stored['tries'] >= self::TRIES) {
            return false;
        }
        $code = (string) preg_replace('/\D/', '', $code);
        if (hash_equals($stored['digest'], $this->box->digest('one-time-code', $subject."\0".$code))) {
            $this->cacheApp->deleteItem($this->key($subject));

            return true;
        }
        ++$stored['tries'];
        $this->cacheApp->save($item->set($stored)->expiresAfter(max(1, $stored['expires'] - time())));

        return false;
    }

    private function key(string $subject): string
    {
        return 'otc.'.hash('sha256', $subject);
    }
}
