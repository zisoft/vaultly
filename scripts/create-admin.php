<?php

declare(strict_types=1);

// One-time bootstrap: create the first admin account.
// Usage: php scripts/create-admin.php <username>
// Password is read hidden from the terminal, or from ADMIN_PASSWORD env var.
if (PHP_SAPI !== 'cli') {
    exit("CLI only\n");
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'Vaultly\\';
    if (str_starts_with($class, $prefix)) {
        $file = __DIR__ . '/../src/' . substr($class, strlen($prefix)) . '.php';
        if (is_file($file)) {
            require_once $file;
        }
    }
});

use Vaultly\Config;
use Vaultly\Database;
use Vaultly\UserRepository;

$username = $argv[1] ?? '';
if ($username === '') {
    fwrite(STDERR, "Usage: php scripts/create-admin.php <username>\n");
    exit(1);
}

$password = getenv('ADMIN_PASSWORD') ?: '';
if ($password === '') {
    echo 'Password: ';
    if (function_exists('posix_isatty') && posix_isatty(STDIN)) {
        exec('stty -echo');
    }
    $password = trim((string) fgets(STDIN));
    if (function_exists('posix_isatty') && posix_isatty(STDIN)) {
        exec('stty echo');
    }
    echo "\n";
}

if (($error = UserRepository::validateCredentials($username, $password)) !== null) {
    fwrite(STDERR, "Error: $error\n");
    exit(1);
}

try {
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
} catch (Throwable) {
    fwrite(STDERR, "Error: database connection failed\n");
    exit(1);
}

if (UserRepository::findByUsername($pdo, $username) !== null) {
    fwrite(STDERR, "Error: username '$username' already exists\n");
    exit(1);
}

UserRepository::create($pdo, $username, $password, 'admin');
echo "Admin '$username' created.\n";
