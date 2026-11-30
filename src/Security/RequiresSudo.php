<?php

declare(strict_types=1);

namespace App\Security;

/** Pages that want the password typed recently (see Sudo). */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD)]
final readonly class RequiresSudo
{
}
