<?php

declare(strict_types=1);

namespace App\Mail\Exception;

/**
 * The mail server could not be reached, or failed for another reason than
 * the credentials.
 */
final class MailServerUnavailable extends \RuntimeException
{
    public function __construct(?\Throwable $previous = null)
    {
        parent::__construct('The mail server is unavailable.', 0, $previous);
    }
}
