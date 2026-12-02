<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\UserSettings;
use PHPUnit\Framework\TestCase;

final class UserSettingsTest extends TestCase
{
    public function testASearchIsKeptOnceThenForgottenAndTheListStaysShort(): void
    {
        $settings = new UserSettings('a@mail.test');

        self::assertTrue($settings->toggleSearch(' from:alice '));
        self::assertSame(['from:alice'], $settings->savedSearches);
        self::assertFalse($settings->toggleSearch('from:alice'));
        self::assertSame([], $settings->savedSearches);

        foreach (range(1, UserSettings::SAVED_SEARCHES + 5) as $i) {
            $settings->toggleSearch('q'.$i);
        }
        self::assertCount(UserSettings::SAVED_SEARCHES, $settings->savedSearches);
        self::assertSame('q6', $settings->savedSearches[0], 'the oldest go first');
    }
}
