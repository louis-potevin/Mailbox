<?php

declare(strict_types=1);

namespace App\Tests\Imap;

use App\Imap\ImapClient;
use App\Mail\SearchQuery;
use PHPUnit\Framework\TestCase;

final class SearchCriteriaTest extends TestCase
{
    public function testUserInputNeverReachesTheCommandText(): void
    {
        [$text, $values] = SearchQuery::parse("from:x\" \"a\r\nA1 LOGOUT\" is:unread larger:2M")->criteria(static fn (): null => null)->compile();

        self::assertStringNotContainsString('LOGOUT', $text);
        self::assertStringNotContainsString('"', $text);
        self::assertStringContainsString('UNSEEN', $text);
        self::assertStringContainsString('LARGER 2097152', $text);
        foreach ($values as $value) {
            self::assertDoesNotMatchRegularExpression('/[\r\n\0]/', $value);
        }
    }

    public function testLabelsAndDates(): void
    {
        [$text] = SearchQuery::parse('label:Work after:2026-11-01')->criteria(static fn (string $n): ?string => 'Work' === $n ? '$label_0a1b2c3d' : null)->compile();

        self::assertSame('KEYWORD $label_0a1b2c3d SINCE 1-Nov-2026', $text);
    }

    public function testSequenceSets(): void
    {
        self::assertSame('1:3,7', ImapClient::sequenceSet([3, 1, 2, 7, 7]));
        $this->expectException(\InvalidArgumentException::class);
        ImapClient::sequenceSet([0]);
    }
}
