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

use Vaultly\Auth;
use Vaultly\Config;
use Vaultly\Database;
use Vaultly\UserRepository;

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Let the built-in server serve real static files (CSS, ...).
if (PHP_SAPI === 'cli-server' && $path !== '/' && is_file(__DIR__ . $path)) {
    return false;
}

function render(string $view, array $vars = [], int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    extract($vars, EXTR_SKIP);
    require __DIR__ . '/../src/Views/' . $view;
}

function redirect(string $to): void
{
    header('Location: ' . $to);
    exit;
}

function jsonError(int $status, string $code, string $message): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => ['code' => $code, 'message' => $message]]);
    exit;
}

// Health check: no session needed.
if ($method === 'GET' && $path === '/api/v1/health') {
    try {
        Database::pdo(Config::load(dirname(__DIR__)))->query('SELECT 1');
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'ok']);
    } catch (Throwable) {
        jsonError(503, 'db_unavailable', 'Database unavailable');
    }
    exit;
}

Auth::start();

if ($method === 'GET' && $path === '/') {
    $user = Auth::currentUser();
    if ($user === null) {
        redirect('/login');
    }
    render('dashboard.php', ['user' => $user, 'csrf' => Auth::csrfToken()]);
    exit;
}

if ($method === 'GET' && $path === '/login') {
    if (Auth::currentUser() !== null) {
        redirect('/');
    }
    render('login.php', ['csrf' => Auth::csrfToken(), 'error' => null]);
    exit;
}

if ($method === 'POST' && $path === '/login') {
    if (!Auth::validateCsrf($_POST['csrf'] ?? null)) {
        render('login.php', ['csrf' => Auth::csrfToken(), 'error' => 'Invalid form. Please try again.'], 403);
        exit;
    }
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    if ($username === '' || $password === '') {
        render('login.php', ['csrf' => Auth::csrfToken(), 'error' => 'Username and password are required.'], 400);
        exit;
    }
    try {
        $result = Auth::login(Database::pdo(Config::load(dirname(__DIR__))), $username, $password,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown');
    } catch (Throwable) {
        jsonError(500, 'server_error', 'Something went wrong');
    }
    if ($result['ok']) {
        redirect('/');
    }
    $status = $result['reason'] === 'rate_limited' ? 429 : 401;
    $error = $result['reason'] === 'rate_limited'
        ? 'Too many failed attempts. Try again later.'
        : 'Invalid username or password.';
    render('login.php', ['csrf' => Auth::csrfToken(), 'error' => $error], $status);
    exit;
}

if ($method === 'POST' && $path === '/logout') {
    if (Auth::currentUser() !== null && Auth::validateCsrf($_POST['csrf'] ?? null)) {
        Auth::logout();
    }
    redirect('/login');
}

// --- User management (admin only) ---

/** Returns the logged-in admin, or exits with login redirect / 403. */
function requireAdmin(): array
{
    $user = Auth::currentUser();
    if ($user === null) {
        redirect('/login');
    }
    if ($user['role'] !== 'admin') {
        render('forbidden.php', [], 403);
        exit;
    }
    return $user;
}

function renderUsers(PDO $pdo, ?string $error = null, int $status = 200): void
{
    render('users.php', [
        'users' => UserRepository::all($pdo),
        'csrf' => Auth::csrfToken(),
        'error' => $error,
    ], $status);
}

if ($method === 'GET' && $path === '/users') {
    requireAdmin();
    renderUsers(Database::pdo(Config::load(dirname(__DIR__))), null);
    exit;
}

if ($method === 'GET' && $path === '/users/new') {
    requireAdmin();
    render('user_new.php', ['csrf' => Auth::csrfToken(), 'error' => null]);
    exit;
}

if ($method === 'POST' && $path === '/users') {
    requireAdmin();
    try {
        $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    } catch (Throwable) {
        render('user_new.php', ['csrf' => Auth::csrfToken(), 'error' => 'Database unavailable.'], 500);
        exit;
    }
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $role = (string) ($_POST['role'] ?? '');
    $formError = static function (?string $error, int $status = 200): void {
        render('user_new.php', ['csrf' => Auth::csrfToken(), 'error' => $error], $status);
        exit;
    };
    if (!Auth::validateCsrf($_POST['csrf'] ?? null)) {
        $formError('Invalid form. Please try again.', 403);
    }
    if (($error = UserRepository::validateCredentials($username, $password)) !== null) {
        $formError($error, 400);
    }
    if (!in_array($role, ['admin', 'user'], true)) {
        $formError('Role must be admin or user.', 400);
    }
    if (UserRepository::findByUsername($pdo, $username) !== null) {
        $formError('Username already taken.', 409);
    }
    try {
        UserRepository::create($pdo, $username, $password, $role);
    } catch (Throwable) {
        $formError('Could not create user. Please try again.', 500);
    }
    redirect('/users');
}

if ($method === 'POST' && preg_match('#^/users/(\d+)/(deactivate|activate)$#', $path, $m)) {
    $me = requireAdmin();
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    if (!Auth::validateCsrf($_POST['csrf'] ?? null)) {
        renderUsers($pdo, 'Invalid form. Please try again.', 403);
        exit;
    }
    $target = UserRepository::findById($pdo, (int) $m[1]);
    if ($target === null) {
        render('not_found.php', [], 404);
        exit;
    }
    if ($m[2] === 'deactivate') {
        if ($target['id'] === $me['id']) {
            renderUsers($pdo, 'You cannot deactivate yourself.', 403);
            exit;
        }
        if ($target['role'] === 'admin' && UserRepository::countActiveAdmins($pdo) <= 1) {
            renderUsers($pdo, 'Cannot deactivate the last active admin.', 409);
            exit;
        }
    }
    UserRepository::setActive($pdo, $target['id'], $m[2] === 'activate');
    redirect('/users');
}

if (str_starts_with($path, '/api/')) {
    jsonError(404, 'not_found', 'Not found');
}
render('not_found.php', [], 404);
