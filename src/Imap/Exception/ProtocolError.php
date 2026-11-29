<?php

declare(strict_types=1);

namespace App\Imap\Exception;

/** The server sent something that is not valid IMAP. */
final class ProtocolError extends ImapException
{
}
