<?php

declare(strict_types=1);

// Single entry point / router. Run locally: make serve
// (php -S localhost:8080 -t public public/index.php)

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

header('Content-Type: application/json; charset=utf-8');

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($path === '/' || $path === '/api/v1/health')) {
    try {
        Database::pdo(Config::load(dirname(__DIR__)))->query('SELECT 1');
        http_response_code(200);
        echo json_encode(['status' => 'ok']);
    } catch (Throwable) {
        http_response_code(503);
        echo json_encode(['error' => ['code' => 'db_unavailable', 'message' => 'Database unavailable']]);
    }
    exit;
}

http_response_code(404);
echo json_encode(['error' => ['code' => 'not_found', 'message' => 'Not found']]);
