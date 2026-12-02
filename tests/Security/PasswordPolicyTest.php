<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Security\PasswordPolicy;
use PHPUnit\Framework\TestCase;

final class PasswordPolicyTest extends TestCase
{
    public function testGuessablePasswordsAreRefused(): void
    {
        foreach (['short', 'aaaaaaaaaaaaaa', 'abababababab', '123456789012', 'password1234', 'Password2026!', 'azertyuiop12', 'qwerty123456', 'motdepasse123', 'iloveyou2026', '111122223333', 'alice.martin2026', '0987654321!!'] as $password) {
            self::assertNotNull(PasswordPolicy::problem($password, 'alice.martin@mail.test'), $password);
        }
    }

    public function testOrdinaryGoodPasswordsPass(): void
    {
        foreach (['correct horse battery staple', 'Tartine-Confiture-42', 'mon chat dort sur le radiateur', 'Zx9!fQ2#mL7v', 'hiver2026 à Brest', 'alice-password-1x'] as $password) {
            self::assertNull(PasswordPolicy::problem($password, 'bob@mail.test'), $password);
        }
    }
}
