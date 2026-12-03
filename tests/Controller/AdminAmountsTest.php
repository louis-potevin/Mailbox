<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Controller\AdminController;
use App\Controller\AdminPlanController;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\InputBag;

final class AdminAmountsTest extends TestCase
{
    public function testAPriceThatCannotBeReadIsNeverTakenAsFree(): void
    {
        self::assertSame(0, AdminPlanController::cents(''));
        self::assertSame(450, AdminPlanController::cents('4.50'));
        self::assertSame(450, AdminPlanController::cents('4,5'));
        self::assertSame(400, AdminPlanController::cents(' 4 '));
        foreach (['-3', 'abc', '4.999', '1e3'] as $typed) {
            self::assertNull(AdminPlanController::cents($typed), $typed);
        }
    }

    public function testAQuotaIsAWholeNumberOfAtLeastZero(): void
    {
        self::assertSame(0, AdminController::quota(new InputBag(['quota_mb' => '0']), null));
        self::assertSame(2048, AdminController::quota(new InputBag(['quota_mb' => '2048']), null));
        self::assertSame(512, AdminController::quota(new InputBag(['quota_mb' => '']), 512));
        foreach (['-1', '-5', 'abc', '', '1.5'] as $typed) {
            try {
                AdminController::quota(new InputBag(['quota_mb' => $typed]), null);
                self::fail($typed.' was accepted');
            } catch (\InvalidArgumentException) {
                self::addToAssertionCount(1);
            }
        }
    }
}
