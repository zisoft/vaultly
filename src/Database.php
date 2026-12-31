<?php

declare(strict_types=1);

namespace Vaultly;

use PDO;
use PDOException;

final class Database
{
    /** One connection per request, reused by every caller. */
    private static ?PDO $instance = null;

    /** @param array<string,string> $config */
    public static function pdo(array $config): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $config['DB_HOST'] ?? '127.0.0.1',
            $config['DB_PORT'] ?? '3306',
            $config['DB_NAME'] ?? 'vaultly',
        );
        try {
            self::$instance = new PDO($dsn, $config['DB_USER'] ?? '', $config['DB_PASS'] ?? '', [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            // TIMESTAMP columns convert using the session time zone; pin it
            // to UTC so gmdate()/UTC_TIMESTAMP() values stay consistent
            // regardless of the host's configured time zone. Best effort:
            // a host that forbids session variables must not brick the app.
            try {
                self::$instance->exec("SET time_zone = '+00:00'");
            } catch (Throwable) {
                error_log('Vaultly: could not set MySQL session time zone to UTC');
            }
            return self::$instance;
        } catch (PDOException) {
            throw new PDOException('Database connection failed');
        }
    }
}
