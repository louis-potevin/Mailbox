<?php

declare(strict_types=1);

namespace App\Security;

/**
 * What makes a password too easy to guess, checked here without sending it
 * anywhere: length and kinds of characters, keyboard runs, the most used
 * passwords (also with "@" for "a" or "0" for "o"), the account's own name,
 * and an estimate of the guesses needed (zxcvbn). Leaked passwords are
 * looked up by PasswordChecker. Messages are encrypted with the password, so
 * a weak one weakens more than the sign-in.
 */
final class PasswordPolicy
{
    public const int MIN = 12;

    /** Lines of keys and runs that people type to reach a length. */
    private const array RUNS = ['0123456789', 'abcdefghijklmnopqrstuvwxyz', 'qwertyuiop', 'asdfghjkl', 'zxcvbnm', 'azertyuiop', 'qsdfghjklm', 'wxcvbn', 'qwertzuiop', 'yxcvbnm', '1qaz2wsx3edc', '1q2w3e4r5t6y'];

    /** Words that most leaked passwords are made of, once runs and digits are taken away. */
    private const array WORDS = ['password', 'motdepasse', 'passwort', 'contrasena', 'contraseña', 'senha', 'parola', 'wachtwoord', 'haslo', 'hasło', 'iloveyou', 'welcome', 'bienvenue', 'letmein', 'admin', 'administrator', 'monkey', 'dragon', 'football', 'soleil', 'princess', 'sunshine', 'master', 'secret', 'changeme', 'mailbox', 'qwerty', 'azerty'];

    /** The rules every password follows, shown as a checklist while it is typed. */
    public const array RULES = [
        'length' => 'At least 12 characters',
        'lower' => 'A lowercase letter',
        'upper' => 'An uppercase letter',
        'digit' => 'A digit',
        'symbol' => 'A symbol, such as ! ? - or a space',
    ];

    /** Letters people swap for look-alike digits and signs: "P@ssw0rd" is "password". */
    private const array LOOKALIKES = ['@' => 'a', '4' => 'a', '0' => 'o', '1' => 'i', '!' => 'i', '|' => 'i', '3' => 'e', '€' => 'e', '5' => 's', '$' => 's', '7' => 't', '+' => 't', '8' => 'b', '9' => 'g'];

    /**
     * The rules a password does not follow yet.
     *
     * @return list<key-of<self::RULES>>
     */
    public static function missing(string $password): array
    {
        return array_keys(array_filter([
            'length' => mb_strlen($password) < self::MIN,
            'lower' => 1 !== preg_match('/\p{Ll}/u', $password),
            'upper' => 1 !== preg_match('/\p{Lu}/u', $password),
            'digit' => 1 !== preg_match('/\p{N}/u', $password),
            'symbol' => 1 !== preg_match('/[^\p{L}\p{N}]/u', $password),
        ]));
    }

    /** Why the password is refused, or null when it will do. */
    public static function problem(string $password, string $address = ''): ?string
    {
        if (mb_strlen($password) > 1000) {
            return 'This password is too long.';
        }
        $missing = self::missing($password);
        if ([] !== $missing) {
            return 'length' === $missing[0] ? 'Use at least 12 characters.' : 'Use lowercase and uppercase letters, digits and symbols.';
        }
        if (null !== ($common = self::common($password, $address))) {
            return $common;
        }
        // An estimate of how many guesses it would take (zxcvbn): dictionaries,
        // names, dates, keyboard patterns, look-alike letters.
        $estimate = new \ZxcvbnPhp\Zxcvbn()->passwordStrength($password, array_filter([...preg_split('/[@._+-]/', mb_strtolower($address)) ?: [], 'mailbox']));
        if ($estimate['score'] < 3) {
            return 'This password is among the first ones tried by attackers. Add words of your own.';
        }

        return null;
    }

    private static function common(string $password, string $address): ?string
    {
        $lower = mb_strtolower($password);
        $name = mb_strtolower(explode('@', $address)[0]);
        // The address, or a part of it ("martin" of alice.martin), also written "m@rt1n".
        foreach ([$name, ...preg_split('/[._+-]+/', $name) ?: []] as $part) {
            if (mb_strlen($part) >= 3 && (str_contains($lower, $part) || str_contains(strtr($lower, self::LOOKALIKES), $part))) {
                return 'Your password must not contain your address.';
            }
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
        $rest = str_replace(self::WORDS, '', strtr($rest, self::LOOKALIKES));
        $rest = (string) preg_replace('/[\d\s\p{P}\p{S}]+/u', '', $rest);
        if (mb_strlen($rest) < 4 || \count(array_unique(mb_str_split($rest))) < 3) {
            return 'This password is among the first ones tried by attackers. Add words of your own.';
        }

        return null;
    }
}
