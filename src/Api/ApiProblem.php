<?php

declare(strict_types=1);

namespace App\Api;

/**
 * An error of the API, as it is told to the program (RFC 9457).
 */
final class ApiProblem extends \RuntimeException
{
    /**
     * @param string                $type    stable identifier of the kind of error
     * @param array<string, string> $headers
     */
    public function __construct(
        public readonly int $status,
        public readonly string $type,
        string $detail,
        public readonly array $headers = [],
        ?\Throwable $previous = null,
    ) {
        parent::__construct($detail, 0, $previous);
    }

    public static function notFound(string $what): self
    {
        return new self(404, 'not-found', $what.' does not exist.');
    }

    public static function invalid(string $detail, ?\Throwable $previous = null): self
    {
        return new self(422, 'invalid', $detail, [], $previous);
    }
}
