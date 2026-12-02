<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Security\PasswordPolicy;
use PHPUnit\Framework\TestCase;

final class PasswordPolicyTest extends TestCase
{
    public function testGuessablePasswordsAreRefused(): void
    {
        foreach (['short', 'aaaaaaaaaaaaaa', 'abababababab', '123456789012', 'password1234', 'Password2026!', 'azertyuiop12', 'qwerty123456', 'motdepasse123', 'iloveyou2026', '111122223333', 'alice.martin2026', '0987654321!!', 'P@ssw0rd', 'P@ssw0rd2026!', 'Pa$$w0rd-2026', 'Azerty123456!', 'Motdepasse2026!', 'B0b-M@rtin-2026', 'tartine-confiture-42', 'TARTINE-CONFITURE-42', 'TartineConfiture42', 'Tartine-Confiture'] as $password) {
            self::assertNotNull(PasswordPolicy::problem($password, 'alice.martin@mail.test'), $password);
        }
    }

    public function testTheChecklistNamesWhatIsMissing(): void
    {
        self::assertSame(['length', 'upper', 'digit', 'symbol'], PasswordPolicy::missing('tartine'));
        self::assertSame([], PasswordPolicy::missing('Tartine-Confiture-42'));
        self::assertSame(['symbol'], PasswordPolicy::missing('TartineConfiture42'));
    }

    public function testOrdinaryGoodPasswordsPass(): void
    {
        foreach (['Correct horse battery staple 7', 'Tartine-Confiture-42', 'Mon chat dort sur le radiateur 2', 'Zx9!fQ2#mL7v', 'Hiver2026 à Brest', 'Kq7m-Vx2p-Hn4t-Rb9w'] as $password) {
            self::assertNull(PasswordPolicy::problem($password, 'bob@mail.test'), $password);
        }
    }
}
