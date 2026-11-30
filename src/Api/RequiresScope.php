<?php

declare(strict_types=1);

namespace App\Api;

/** The scope a token needs to call an action. */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD)]
final readonly class RequiresScope
{
    public function __construct(public Scope $scope)
    {
    }
}
