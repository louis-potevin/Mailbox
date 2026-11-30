<?php

declare(strict_types=1);

namespace App\Compose;

/**
 * A message cannot be sent or saved; the text is meant for the user.
 */
final class ComposeException extends \RuntimeException
{
    /**
     * @param array<string, string|int> $parameters of the translated message
     */
    public function __construct(string $message, public readonly array $parameters = [], ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
