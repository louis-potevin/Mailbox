<?php

declare(strict_types=1);

namespace App\Http;

use Symfony\Component\HttpFoundation\ParameterBag;

/** Numbers of forms: a field left empty is no number, not a broken request. */
final class Input
{
    public static function int(ParameterBag $bag, string $name, int $default = 0): int
    {
        $value = $bag->all()[$name] ?? null;

        return \is_scalar($value) && 1 === preg_match('/^\s*-?\d{1,15}\s*$/', (string) $value) ? (int) $value : $default;
    }
}
