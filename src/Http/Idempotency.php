<?php

declare(strict_types=1);

namespace App\Http;

use App\Api\ApiProblem;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Lock\LockFactory;

/**
 * A program that got no answer can try again without sending twice: with the
 * same Idempotency-Key, the first answer is given again for a day.
 */
final readonly class Idempotency
{
    public function __construct(
        private CacheItemPoolInterface $cacheApp,
        private LockFactory $locks,
    ) {
    }

    /**
     * @param callable(): JsonResponse $call
     */
    public function once(Request $request, string $owner, callable $call): JsonResponse
    {
        $key = (string) $request->headers->get('Idempotency-Key');
        if ('' === $key) {
            return $call();
        }
        if (1 !== preg_match('/^[\x21-\x7e]{8,200}$/', $key)) {
            throw new ApiProblem(400, 'invalid', 'Idempotency-Key: 8 to 200 visible characters.');
        }
        $id = 'idem.'.hash('sha256', $owner."\0".$request->getPathInfo()."\0".$key);
        $lock = $this->locks->createLock($id, 120);
        if (!$lock->acquire()) {
            throw new ApiProblem(409, 'conflict', 'A request with this Idempotency-Key is in progress.', ['Retry-After' => '2']);
        }
        try {
            $item = $this->cacheApp->getItem($id);
            $body = hash('sha256', $request->getContent());
            $known = $item->get();
            if ($item->isHit() && \is_array($known)) {
                if ($known['body'] !== $body) {
                    throw new ApiProblem(422, 'invalid', 'This Idempotency-Key was used for another request.');
                }

                return new JsonResponse($known['json'], $known['status'], ['Idempotency-Replayed' => 'true'], true);
            }
            $response = $call();
            $this->cacheApp->save($item->set(['body' => $body, 'json' => $response->getContent(), 'status' => $response->getStatusCode()])->expiresAfter(86400));

            return $response;
        } finally {
            $lock->release();
        }
    }
}
