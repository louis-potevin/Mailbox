<?php

declare(strict_types=1);

namespace App\Dev;

/**
 * Development-only accounts for `bin/dev seed`. The messages themselves come
 * from {@see \App\Demo\DemoMailbox}, which the home page shares.
 */
final class SeedData
{
    /**
     * Accounts created by `bin/dev seed`, with their passwords (development
     * only). Names mirror DemoMailbox::PEOPLE.
     *
     * @return array<string, array{name: string, password: string, admin: bool}>
     */
    public static function accounts(): array
    {
        return [
            'alice@mail.test' => ['name' => 'Alice Martin', 'password' => 'alice-password-1', 'admin' => false],
            'bob@mail.test' => ['name' => 'Bob Lefèvre', 'password' => 'bob-password-12', 'admin' => false],
            'camille@mail.test' => ['name' => 'Camille Durand', 'password' => 'camille-password', 'admin' => false],
            'admin@mail.test' => ['name' => 'Admin Mailbox', 'password' => 'admin-password-1', 'admin' => true],
        ];
    }
}
