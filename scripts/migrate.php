<?php

declare(strict_types=1);

// Applies pending database migrations (database/migrations/*.sql) once each,
// recording them in the schema_migrations table. Usage: php scripts/migrate.php

$root = dirname(__DIR__);
require_once $root . '/src/Config.php';
require_once $root . '/src/Database.php';

use Vaultly\Config;
use Vaultly\Database;

$config = Config::load($root);
$pdo = Database::pdo($config);
// Migration files use SET ... (SELECT ...) statements; buffer results so
// they do not leave unbuffered queries behind.
if (defined('Pdo\\Mysql::ATTR_USE_BUFFERED_QUERY')) {
    $pdo->setAttribute(\Pdo\Mysql::ATTR_USE_BUFFERED_QUERY, true);
} elseif (defined('PDO::MYSQL_ATTR_USE_BUFFERED_QUERY')) {
    $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
}

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS schema_migrations (
         version VARCHAR(32) PRIMARY KEY,
         applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
     ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
);
$applied = $pdo->query('SELECT version FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
$files = glob($root . '/database/migrations/*.sql') ?: [];
sort($files);

foreach ($files as $file) {
    $version = pathinfo($file, PATHINFO_FILENAME);
    if (in_array($version, $applied, true)) {
        echo "skip  {$version} (already applied)\n";
        continue;
    }
    $sql = (string) file_get_contents($file);
    try {
        // DDL implicitly commits in MySQL/MariaDB, so migrations are not
        // transactional; files must be idempotent (they are).
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
            if ($statement !== '') {
                $pdo->exec($statement);
            }
        }
        $pdo->prepare('INSERT INTO schema_migrations (version) VALUES (:v)')->execute(['v' => $version]);
        echo "applied {$version}\n";
    } catch (Throwable $e) {
        fwrite(STDERR, "FAILED {$version}: " . $e->getMessage() . "\n");
        exit(1);
    }
}
echo "migrations up to date\n";
