<?php

declare(strict_types=1);

namespace App\Server;

/**
 * Result of one DNS check, with the record to publish when it fails.
 */
final readonly class DnsCheck
{
    public const string OK = 'ok';
    public const string WARNING = 'warning';
    public const string ERROR = 'error';

    /**
     * @param list<string> $found records found
     */
    public function __construct(
        public string $name,
        public string $status,
        public string $summary,
        public array $found,
        /** Record to create: "host. TTL IN TYPE value", null when nothing to do. */
        public ?string $expected,
        public string $why,
    ) {
    }
}
