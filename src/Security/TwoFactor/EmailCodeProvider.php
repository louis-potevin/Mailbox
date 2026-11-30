<?php

declare(strict_types=1);

namespace App\Security\TwoFactor;

use App\Entity\TwoFactor;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('scheb_two_factor.provider', ['alias' => 'email'])]
final readonly class EmailCodeProvider extends SentCodeProvider
{
    protected function channel(): string
    {
        return 'email';
    }

    protected function destination(TwoFactor $settings): ?string
    {
        return $settings->email;
    }
}
