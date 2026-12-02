<?php

declare(strict_types=1);

namespace App\Security;

/**
 * What makes a password too easy to guess, checked here without sending it
 * anywhere: length, variety, keyboard runs, the most used passwords and the
 * account's own name. Messages are encrypted with the password, so a weak
 * one weakens more than the sign-in.
 */
final class PasswordPolicy
{
    public const int MIN = 12;

    /** Lines of keys and runs that people type to reach a length. */
    private const array RUNS = ['0123456789', 'abcdefghijklmnopqrstuvwxyz', 'qwertyuiop', 'asdfghjkl', 'zxcvbnm', 'azertyuiop', 'qsdfghjklm', 'wxcvbn', 'qwertzuiop', 'yxcvbnm', '1qaz2wsx3edc', '1q2w3e4r5t6y'];

    /** Words that most leaked passwords are made of, once runs and digits are taken away. */
    private const array WORDS = ['password', 'motdepasse', 'passwort', 'contrasena', 'contraseña', 'senha', 'parola', 'wachtwoord', 'haslo', 'hasło', 'iloveyou', 'welcome', 'bienvenue', 'letmein', 'admin', 'administrator', 'monkey', 'dragon', 'football', 'soleil', 'princess', 'sunshine', 'master', 'secret', 'changeme', 'mailbox', 'qwerty', 'azerty'];

    /** Why the password is refused, or null when it will do. */
    public static function problem(string $password, string $address = ''): ?string
    {
        if (mb_strlen($password) < self::MIN) {
            return 'Use at least 12 characters.';
        }
        $lower = mb_strtolower($password);
        $name = mb_strtolower(explode('@', $address)[0]);
        if (mb_strlen($name) >= 3 && str_contains($lower, $name)) {
            return 'Your password must not contain your address.';
        }
        if (\count(array_unique(mb_str_split($lower))) < 5) {
            return 'This password repeats too few characters: anyone could guess it.';
        }
        // What is left once keyboard runs, words and digits are taken away.
        $rest = $lower;
        foreach (self::RUNS as $run) {
            for ($n = mb_strlen($run); $n >= 4; --$n) {
                for ($i = 0; $i + $n <= mb_strlen($run); ++$i) {
                    $part = mb_substr($run, $i, $n);
                    $rest = str_replace([$part, strrev($part)], '', $rest);
                }
            }
        }
        $rest = str_replace(self::WORDS, '', $rest);
        $rest = (string) preg_replace('/[\d\s\p{P}\p{S}]+/u', '', $rest);
        if (mb_strlen($rest) < 4 || \count(array_unique(mb_str_split($rest))) < 3) {
            return 'This password is among the first ones tried by attackers. Add words of your own.';
        }

        return null;
    }
}
