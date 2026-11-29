<?php

declare(strict_types=1);

namespace App\Mail\Exception;

/**
 * The IMAP password of the session is gone (session or key cookie lost):
 * the user has to sign in again.
 */
final class MailSessionExpired extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('The mail session has expired.');
    }
}
