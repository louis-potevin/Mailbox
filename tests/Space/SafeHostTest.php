<?php

declare(strict_types=1);

namespace App\Tests\Space;

use App\Space\SafeHost;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class SafeHostTest extends TestCase
{
    #[TestWith(['1.1.1.1', true])]
    #[TestWith(['2606:4700:4700::1111', true])]
    #[TestWith(['127.0.0.1', false])]
    #[TestWith(['10.1.2.3', false])]
    #[TestWith(['172.20.0.1', false])]
    #[TestWith(['192.168.1.1', false])]
    #[TestWith(['169.254.169.254', false])]
    #[TestWith(['100.64.0.1', false])]
    #[TestWith(['0.0.0.0', false])]
    #[TestWith(['::1', false])]
    #[TestWith(['::ffff:127.0.0.1', false])]
    #[TestWith(['::ffff:10.0.0.1', false])]
    #[TestWith(['fd00::1', false])]
    #[TestWith(['fe80::1', false])]
    #[TestWith(['224.0.0.1', false])]
    public function testOnlyPublicAddresses(string $ip, bool $public): void
    {
        self::assertSame($public, SafeHost::isPublic($ip));
    }

    public function testRefusesOurNetwork(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new SafeHost(false)->resolve('localhost');
    }
}
