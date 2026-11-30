<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\HttpFoundation\Request;

/**
 * Sensitive pages want the password again when it was typed too long ago:
 * a browser left open must not be enough to take over an account.
 */
final readonly class Sudo
{
    public const int LIFETIME = 900;
    private const string KEY = 'mailbox.sudo';

    public function grant(Request $request): void
    {
        $request->getSession()->set(self::KEY, time());
    }

    public function isGranted(Request $request): bool
    {
        $at = $request->getSession()->get(self::KEY);

        return \is_int($at) && $at <= time() && time() - $at < self::LIFETIME;
    }
}
