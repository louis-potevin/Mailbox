<?php

declare(strict_types=1);

namespace App\Doctrine;

use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Connection;
use Doctrine\DBAL\Driver\Middleware;
use Doctrine\DBAL\Driver\Middleware\AbstractDriverMiddleware;

/**
 * SQLite for many requests at once: reading while another writes, and
 * waiting for one's turn instead of failing.
 */
final class SqliteMiddleware implements Middleware
{
    public function wrap(Driver $driver): Driver
    {
        return new class($driver) extends AbstractDriverMiddleware {
            public function connect(#[\SensitiveParameter] array $params): Connection
            {
                $connection = parent::connect($params);
                if (str_contains((string) ($params['driver'] ?? ''), 'sqlite')) {
                    $connection->exec('PRAGMA journal_mode=WAL');
                    $connection->exec('PRAGMA synchronous=NORMAL');
                    $connection->exec('PRAGMA busy_timeout=5000');
                    $connection->exec('PRAGMA foreign_keys=ON');
                }

                return $connection;
            }
        };
    }
}
