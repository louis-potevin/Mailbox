<?php

declare(strict_types=1);

namespace App\Tests\Space;

use App\Space\SpaceRequest;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class SpaceRequestTest extends TestCase
{
    #[TestWith(['/s/0123456789abcdef/folder/INBOX?page=2', '0123456789abcdef', '/folder/INBOX', '/s/0123456789abcdef'])]
    #[TestWith(['/s/0123456789abcdef', '0123456789abcdef', '/', '/s/0123456789abcdef'])]
    #[TestWith(['/folder/INBOX', null, '/folder/INBOX', ''])]
    #[TestWith(['/s/0123', null, '/s/0123', ''])]
    #[TestWith(['/s/0123456789abcdefff/x', null, '/s/0123456789abcdefff/x', ''])]
    public function testThePrefixIsTheBase(string $uri, ?string $space, string $path, string $base): void
    {
        $request = SpaceRequest::create($uri);
        self::assertInstanceOf(SpaceRequest::class, $request);
        self::assertSame($space, $request->space());
        self::assertSame($path, $request->getPathInfo());
        self::assertSame($base, $request->getBaseUrl());
        self::assertSame('', $request->getBasePath());
        self::assertSame($uri, $request->getRequestUri());
    }
}
