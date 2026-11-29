<?php

declare(strict_types=1);

namespace App\Server;

/**
 * Result of one DNS check, with the record to publish when it fails.
 */
final class DnsCheck
{
    public const OK = 'ok';
    public const WARNING = 'warning';
    public const ERROR = 'error';

    /**
     * @param list<string> $found records found
     */
    public function __construct(
        public readonly string $name,
        public readonly string $status,
        public readonly string $summary,
        public readonly array $found,
        /** Record to create: "host. TTL IN TYPE value", null when nothing to do. */
        public readonly ?string $expected,
        public readonly string $why,
    ) {
    }
}
