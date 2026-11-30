<?php

declare(strict_types=1);

namespace App\Security\TwoFactor;

use App\Repository\TwoFactorRepository;
use App\Security\MailUser;
use Scheb\TwoFactorBundle\Model\PersisterInterface;

/** Saves used recovery codes. */
final readonly class Persister implements PersisterInterface
{
    public function __construct(private TwoFactorRepository $twoFactor)
    {
    }

    public function persist(object $user): void
    {
        if ($user instanceof MailUser && null !== $user->twoFactor()) {
            $this->twoFactor->save($user->twoFactor());
        }
    }
}
