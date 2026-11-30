<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

/*
 * One server needs nothing: files and SQLite. With REDIS_DSN, the cache, the
 * limits, the locks and the sessions are shared, and the web application can
 * run on several servers (with PostgreSQL as DATABASE_URL).
 */
return static function (ContainerConfigurator $container): void {
    $dsn = $_SERVER['REDIS_DSN'] ?? $_ENV['REDIS_DSN'] ?? '';
    if ('' === $dsn) {
        return;
    }
    $container->extension('framework', [
        'cache' => ['app' => 'cache.adapter.redis', 'default_redis_provider' => '%env(REDIS_DSN)%'],
        'session' => ['handler_id' => '%env(REDIS_DSN)%'],
        'lock' => ['default' => '%env(REDIS_DSN)%'],
    ]);
};
