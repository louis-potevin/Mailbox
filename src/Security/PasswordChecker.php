<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\Validator\Constraints\NotCompromisedPassword;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * PasswordPolicy, then the list of passwords seen in data leaks (Have I Been
 * Pwned, more than 900 million). Only the first five characters of the
 * password's SHA-1 digest are sent; the service answers with every digest
 * that starts with them, and the comparison is made here. When the service
 * does not answer, the local checks alone decide.
 */
final readonly class PasswordChecker
{
    public function __construct(private ValidatorInterface $validator)
    {
    }

    public function problem(#[\SensitiveParameter] string $password, string $address = ''): ?string
    {
        $problem = PasswordPolicy::problem($password, $address);
        if (null !== $problem) {
            return $problem;
        }
        if (\count($this->validator->validate($password, new NotCompromisedPassword(skipOnError: true))) > 0) {
            return 'This password appeared in a data leak: attackers try those first. Choose another one.';
        }

        return null;
    }
}
