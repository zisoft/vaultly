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
        // Split on a semicolon at end of line, so a ';' inside a string
        // literal does not break a statement apart.
        foreach (array_filter(array_map('trim', preg_split('/;\s*\n/', $sql) ?: [])) as $statement) {
            if ($statement !== '') {
                // Drain any result set (e.g. EXECUTE ... SELECT 1) so the next
                // statement does not hit "unbuffered queries are active".
                $stmt = $pdo->prepare($statement);
                $stmt->execute();
                $stmt->fetchAll();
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
