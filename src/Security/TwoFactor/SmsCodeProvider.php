<?php

declare(strict_types=1);

namespace App\Security\TwoFactor;

use App\Entity\TwoFactor;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('scheb_two_factor.provider', ['alias' => 'sms'])]
final readonly class SmsCodeProvider extends SentCodeProvider
{
    protected function channel(): string
    {
        return 'sms';
    }

    protected function destination(TwoFactor $settings): ?string
    {
        return $settings->phone;
    }
}
