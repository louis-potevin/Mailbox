<?php

declare(strict_types=1);

namespace App\Imap;

/**
 * A value always sent as an IMAP literal (a whole message for APPEND).
 */
final readonly class Literal
{
    public function __construct(public string $bytes)
    {
    }
}
