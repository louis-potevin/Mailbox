<?php

declare(strict_types=1);

namespace App\Api;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Address of this service as the world knows it. From the configuration: the
 * Host header of a request is whatever its sender wrote.
 */
final readonly class PublicUrl
{
    public function __construct(
        private RequestStack $requests,
        #[Autowire(env: 'MAILBOX_URL')] private string $url,
    ) {
    }

    public function base(): string
    {
        return '' !== $this->url ? rtrim($this->url, '/') : (string) $this->requests->getMainRequest()?->getSchemeAndHttpHost();
    }

    public function mcp(): string
    {
        return $this->base().'/mcp';
    }

    public function api(): string
    {
        return $this->base().'/api/v1';
    }
}
