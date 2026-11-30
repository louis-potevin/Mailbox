<?php

declare(strict_types=1);

namespace App\Tests\Http;

use App\Http\LocalUrl;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class LocalUrlTest extends TestCase
{
    #[TestWith(['/folder/INBOX?page=2', true])]
    #[TestWith(['/', true])]
    #[TestWith(['//evil.example', false])]
    #[TestWith(["/\t/evil.example", false])]
    #[TestWith(["/\n/evil.example", false])]
    #[TestWith(['/\\evil.example', false])]
    #[TestWith(['https://evil.example', false])]
    #[TestWith(['', false])]
    public function testOnlyLocalPaths(string $url, bool $accepted): void
    {
        self::assertSame($accepted ? $url : null, LocalUrl::check($url));
    }
}
