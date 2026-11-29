<?php

declare(strict_types=1);

namespace App\Imap\Exception;

/** The server cannot be reached, or the connection broke. */
final class ConnectionFailed extends ImapException
{
}
