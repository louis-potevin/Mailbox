<?php

declare(strict_types=1);

namespace App\Tests\Compose;

use App\Compose\Composer;
use PHPUnit\Framework\TestCase;

final class PrefixTest extends TestCase
{
    public function testAReplyIsNotPrefixedTwiceWhateverTheLanguage(): void
    {
        foreach (['Re: Devis', 'AW: Angebot', 'Ответ: Отчёт', 'ΑΠ: Θέμα', 'رد: اجتماع', 'תשובה: פגישה', 'پاسخ: جلسه', '回复：会议'] as $subject) {
            self::assertSame($subject, Composer::prefixed('Re: ', $subject));
        }
        self::assertSame('Re: Devis', Composer::prefixed('Re: ', 'Devis'));
        self::assertSame('Fwd: Пересылка', Composer::prefixed('Fwd: ', 'Пересылка'), 'a word that only begins like a prefix is a subject');
        self::assertSame('Пересл: Отчёт', Composer::prefixed('Fwd: ', 'Пересл: Отчёт'));
    }
}
