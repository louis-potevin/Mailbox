<?php

declare(strict_types=1);

namespace App\Security;

use App\Repository\TwoFactorRepository;

/**
 * The password the mail server expects for an account.
 *
 * Mail applications only know "address and password": they could ignore the
 * second step. So once it is on, the mail server holds a password derived
 * from the account's with a key of this application. Typing the account's
 * password in a mail application then fails (application passwords replace
 * it), while signing in here works as before.
 */
final readonly class MailPassword
{
    public function __construct(
        private TwoFactorRepository $twoFactor,
        private SecretBox $box,
    ) {
    }

    public function effective(string $address, #[\SensitiveParameter] string $password): string
    {
        return $this->twoFactor->forOwner($address)?->derivedPassword ? $this->derive($address, $password) : $password;
    }

    public function derive(string $address, #[\SensitiveParameter] string $password): string
    {
        return $this->box->digest('mail-password', mb_strtolower($address)."\0".$password);
    }
}
