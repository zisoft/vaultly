<?php

declare(strict_types=1);

// End-to-end regression tests against a scratch MariaDB database and the
// real built-in server. Covers the router-level bugs unit tests cannot:
// CSRF fall-through on tag forms and bundle PATCH field preservation.
// Usage: php scripts/integration-test.php   (requires local MariaDB)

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
use Vaultly\TokenRepository;
use Vaultly\UserRepository;

$root = dirname(__DIR__);
$checks = 0;
$failures = 0;
function check(bool $condition, string $case): void
{
    global $checks, $failures;
    $checks++;
    if ($condition) {
        echo "ok   {$case}\n";
    } else {
        $failures++;
        echo "FAIL {$case}\n";
    }
}

function http(string $method, string $url, array $headers = [], ?string $body = null, array &$cookies = []): array
{
    $headerLines = [];
    foreach ($headers as $k => $v) {
        $headerLines[] = "{$k}: {$v}";
    }
    if ($cookies !== []) {
        $headerLines[] = 'Cookie: ' . implode('; ', array_map(static fn($k, $v) => "{$k}={$v}", array_keys($cookies), $cookies));
    }
    $ctx = stream_context_create(['http' => [
        'method' => $method, 'header' => implode("\r\n", $headerLines),
        'content' => $body ?? '', 'ignore_errors' => true, 'timeout' => 10,
        'follow_location' => 0, // keep 302s visible and capture the regenerated session cookie
    ]]);
    $response = @file_get_contents($url, false, $ctx);
    $status = 0;
    foreach ($http_response_header ?? [] as $line) {
        if (preg_match('#^HTTP/\S+ (\d{3})#', $line, $m)) {
            $status = (int) $m[1];
        } elseif (preg_match('#^Set-Cookie:\s*([^=;]+)=([^;]*)#i', $line, $m)) {
            $cookies[$m[1]] = $m[2];
        }
    }
    return [$status, $response === false ? '' : $response];
}

function csrfFrom(string $html): ?string
{
    return preg_match('/name="csrf" value="([^"]+)"/', $html, $m) ? $m[1] : null;
}

$envBackup = (string) file_get_contents($root . '/.env');
$testEnv = preg_replace('/^DB_NAME=.*$/m', 'DB_NAME="vaultly_integration"', $envBackup);
$testEnv = preg_replace('/^APP_ENV=.*$/m', 'APP_ENV="local"', $testEnv); // API tokens need HTTPS only in production
file_put_contents($root . '/.env', $testEnv);

$server = null;
try {
    shell_exec('mariadb -u mario -e "DROP DATABASE IF EXISTS vaultly_integration; CREATE DATABASE vaultly_integration; GRANT ALL PRIVILEGES ON vaultly_integration.* TO \'vaultly\'@\'127.0.0.1\'; FLUSH PRIVILEGES;" 2>/dev/null');
    shell_exec('php ' . escapeshellarg($root . '/scripts/migrate.php') . ' >/dev/null 2>&1');

    $pdo = Database::pdo(Config::load($root));
    $userId = UserRepository::create($pdo, 'itest', 'IntegrationTest123!', 'admin');
    $token = TokenRepository::create($pdo, $userId, 'itest', 30);

    $server = proc_open(
        [PHP_BINARY, '-S', 'localhost:8099', '-t', $root . '/public', $root . '/public/index.php'],
        [['pipe', 'r'], ['file', '/tmp/vaultly_itest.log', 'a'], ['file', '/tmp/vaultly_itest.log', 'a']],
        $pipes
    );
    $base = 'http://localhost:8099';
    for ($i = 0; $i < 10; $i++) {
        [$status] = http('GET', $base . '/api/health');
        if ($status === 200) {
            break;
        }
        usleep(200000);
    }
    check($status === 200, 'server boots and health check passes');

    // --- Finding 1: bad CSRF on POST /tags must not create the tag ---
    $cookies = [];
    [, $loginPage] = http('GET', $base . '/login', [], null, $cookies);
    $csrf = csrfFrom($loginPage);
    check($csrf !== null, 'login page yields a CSRF token');
    [$status] = http('POST', $base . '/login', ['Content-Type' => 'application/x-www-form-urlencoded'],
        http_build_query(['csrf' => $csrf, 'username' => 'itest', 'password' => 'IntegrationTest123!']), $cookies);
    check($status === 302, 'login succeeds');

    [, $tagsPage] = http('GET', $base . '/tags', [], null, $cookies);
    $csrf = csrfFrom($tagsPage);
    [$status] = http('POST', $base . '/tags', ['Content-Type' => 'application/x-www-form-urlencoded'],
        http_build_query(['csrf' => 'bogus', 'name' => 'csrf-victim']), $cookies);
    check($status === 403, 'POST /tags with bad CSRF returns 403');
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM tags WHERE user_id = :uid AND name = :name');
    $stmt->execute(['uid' => $userId, 'name' => 'csrf-victim']);
    check((int) $stmt->fetchColumn() === 0, 'bad-CSRF tag was not created');

    [$status] = http('POST', $base . '/tags', ['Content-Type' => 'application/x-www-form-urlencoded'],
        http_build_query(['csrf' => $csrf, 'name' => 'good-tag']), $cookies);
    $stmt->execute(['uid' => $userId, 'name' => 'good-tag']);
    check($status === 302 && (int) $stmt->fetchColumn() === 1, 'good-CSRF tag is created');

    // --- Finding 3: PATCHing only a bundle's name keeps its other fields ---
    $auth = ['Authorization' => 'Token ' . $token, 'Content-Type' => 'application/json'];
    [$status, $created] = http('POST', $base . '/api/bundles', $auth,
        json_encode(['name' => 'Original', 'is_read' => 0, 'shared' => 'shared', 'sort' => 'oldest']));
    $bundle = json_decode($created, true);
    check($status === 201 && ($bundle['is_read'] ?? null) === 0, 'bundle created with is_read=0');
    [$status, $patched] = http('PATCH', $base . '/api/bundles/' . $bundle['id'], $auth,
        json_encode(['name' => 'Renamed']));
    $patched = json_decode($patched, true);
    check($status === 200 && $patched['name'] === 'Renamed'
        && $patched['is_read'] === 0 && $patched['shared'] === 'shared' && $patched['sort'] === 'oldest',
        'PATCH name only preserves is_read/shared/sort');

    // --- Envelope shape ---
    [$status, $list] = http('GET', $base . '/api/bookmarks', $auth);
    $list = json_decode($list, true);
    check($status === 200 && array_keys($list) === ['count', 'next', 'previous', 'results'],
        'GET /api/bookmarks returns the Linkding envelope');
} finally {
    if (is_resource($server)) {
        proc_terminate($server);
        proc_close($server);
    }
    file_put_contents($root . '/.env', $envBackup);
    shell_exec('mariadb -u mario -e "DROP DATABASE IF EXISTS vaultly_integration;" 2>/dev/null');
}

echo $failures === 0 ? "integration: all {$checks} checks passed\n" : "integration: {$failures} of {$checks} checks FAILED\n";
exit($failures === 0 ? 0 : 1);
