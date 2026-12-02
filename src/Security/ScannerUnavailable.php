<?php

declare(strict_types=1);

namespace App\Security;

/** The virus scanner could not give a verdict: nothing is let through unchecked. */
final class ScannerUnavailable extends \RuntimeException
{
}
