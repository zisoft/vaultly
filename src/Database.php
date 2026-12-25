<?php

declare(strict_types=1);

namespace Vaultly;

use PDO;
use PDOException;

final class Database
{
    /** @param array<string,string> $config */
    public static function pdo(array $config): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $config['DB_HOST'] ?? '127.0.0.1',
            $config['DB_PORT'] ?? '3306',
            $config['DB_NAME'] ?? 'vaultly',
        );
        try {
            return new PDO($dsn, $config['DB_USER'] ?? '', $config['DB_PASS'] ?? '', [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException) {
            throw new PDOException('Database connection failed');
        }
    }
}
