<?php

declare(strict_types=1);

namespace App\Mail\Exception;

use App\Entity\ConnectedAccount;

/** Another mailbox that cannot be opened until its owner does something. */
final class SpaceClosed extends \RuntimeException
{
    public function __construct(public readonly ConnectedAccount $account, string $message, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
