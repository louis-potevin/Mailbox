<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Api\OpenApi;
use App\Api\RequiresScope;
use App\Controller\Api\MailController;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Attribute\Route;

/** The documentation says what the API does. */
final class OpenApiTest extends TestCase
{
    public function testEveryRouteIsDocumentedWithItsScope(): void
    {
        $real = [];
        foreach (new \ReflectionClass(MailController::class)->getMethods() as $method) {
            foreach ($method->getAttributes(Route::class) as $attribute) {
                $route = $attribute->newInstance();
                $scope = $method->getAttributes(RequiresScope::class)[0] ?? null;
                foreach ($route->methods as $verb) {
                    $path = \is_string($route->path) ? $route->path : '';
                    $real[$verb.' '.$path] = $scope?->newInstance()->scope->value;
                }
            }
        }
        $documented = [];
        $ids = [];
        foreach (OpenApi::groups() as $group) {
            foreach ($group['operations'] as $op) {
                $documented[$op['method'].' '.$op['path']] = $op['scope'];
                $ids[] = $op['id'];
                foreach (['body', 'response'] as $json) {
                    self::assertTrue(null === $op[$json] || null !== json_decode($op[$json]), $op['path'].' '.$json);
                }
            }
        }
        ksort($real);
        ksort($documented);
        self::assertSame($real, $documented);
        self::assertSame($ids, array_unique($ids));
        // Everything but the identity of the account needs a scope.
        self::assertSame(['GET /me'], array_keys(array_filter($real, is_null(...))));
    }
}
