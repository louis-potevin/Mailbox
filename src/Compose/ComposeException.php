<?php

declare(strict_types=1);

namespace App\Compose;

/**
 * A message cannot be sent or saved; the text is meant for the user.
 */
final class ComposeException extends \RuntimeException
{
}
