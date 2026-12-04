<?php

declare(strict_types=1);

namespace App\Tests\Beta;

use App\Beta\TrackerCheck;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TrackerCheckTest extends TestCase
{
    public function testNoImagesIsEmpty(): void
    {
        self::assertSame([], TrackerCheck::trackers('<p>Hello, no pictures here.</p>'));
    }

    public function testKnownTrackerHost(): void
    {
        $html = '<p>Hi</p><img src="https://track.list-manage.com/open.php?u=42" width="80" height="60">';
        self::assertSame(['track.list-manage.com'], TrackerCheck::trackers($html));
    }

    #[DataProvider('invisiblePixels')]
    public function testInvisiblePixel(string $img): void
    {
        self::assertSame(['pixel.example.com'], TrackerCheck::trackers($img));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invisiblePixels(): iterable
    {
        yield 'tiny attributes' => ['<img src="https://pixel.example.com/p.gif" width="1" height="1">'];
        yield 'zero size' => ['<img src="https://pixel.example.com/p.gif" width="0" height="0">'];
        yield 'style 1px' => ['<img src="https://pixel.example.com/p.gif" style="width:1px;height:1px">'];
        yield 'display none' => ['<img src="https://pixel.example.com/p.gif" style="display:none">'];
        yield 'hidden' => ['<img src="https://pixel.example.com/p.gif" style="visibility: hidden">'];
    }

    public function testVisibleOrdinaryImageIsIgnored(): void
    {
        $html = '<img src="https://cdn.example.com/photo.jpg" width="600" height="400">';
        self::assertSame([], TrackerCheck::trackers($html));
    }

    public function testCidAndDataImagesIgnored(): void
    {
        $html = '<img src="cid:logo@x" width="1" height="1"><img src="data:image/gif;base64,AAAA" width="1">';
        self::assertSame([], TrackerCheck::trackers($html));
    }

    public function testHostIsDedupedAndWwwStripped(): void
    {
        $html = '<img src="https://www.pixel.example.com/a.gif" width="1" height="1">'
            .'<img src="https://pixel.example.com/b.gif" style="display:none">';
        self::assertSame(['pixel.example.com'], TrackerCheck::trackers($html));
    }
}
