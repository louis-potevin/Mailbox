<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Api\Scope;
use App\Api\TokenManager;
use App\Security\SecretBox;
use PHPUnit\Framework\TestCase;

final class TokenTest extends TestCase
{
    public function testTokensAreRecognised(): void
    {
        $token = TokenManager::generate(TokenManager::PERSONAL);
        self::assertTrue(TokenManager::isWellFormed($token));
        self::assertNotSame($token, TokenManager::generate(TokenManager::PERSONAL));
        foreach ([substr($token, 0, -1), $token.'0', strrev($token), str_replace('pat', 'xxx', $token), '', 'mbx_pat_'.str_repeat('a', 48)] as $wrong) {
            self::assertFalse(TokenManager::isWellFormed($wrong), $wrong);
        }
    }

    public function testScopes(): void
    {
        self::assertSame(['mail:read', 'mail:send'], Scope::filter(['mail:send', 'mail:read', 'mail:send', 'root', 3]));
        self::assertSame([], Scope::filter([]));
    }

    public function testASealedPasswordNeedsTheToken(): void
    {
        $box = new SecretBox(str_repeat('k', 32));
        $sealed = $box->sealWith('api', 'token', 'secret');
        self::assertSame('secret', $box->openWith('api', 'token', $sealed));
        self::assertNull($box->openWith('api', 'other', $sealed));
        // What the database keeps of the token does not open it either.
        self::assertNull($box->open('api:'.hash('sha256', 'token'), $sealed));
        self::assertNull(new SecretBox(str_repeat('x', 32))->openWith('api', 'token', $sealed));
        self::assertNull($box->openWith('api', 'token', substr($sealed, 0, -2).'AA'));
        self::assertNull($box->open('api', ''));
    }
}
