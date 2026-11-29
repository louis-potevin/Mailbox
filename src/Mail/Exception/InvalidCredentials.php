<?php

declare(strict_types=1);

namespace App\Mail\Exception;

/**
 * The mail server refused the address or the password.
 */
final class InvalidCredentials extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('The mail server refused the address or the password.');
    }
}
