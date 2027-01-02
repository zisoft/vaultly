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
use Vaultly\AutoTagging;
use Vaultly\BookmarkRepository;
use Vaultly\BundleRepository;
use Vaultly\FaviconCache;
use Vaultly\MetadataFetcher;
use Vaultly\Config;
use Vaultly\NetscapeExport;
use Vaultly\NetscapeImport;
use Vaultly\ShareRepository;
use Vaultly\TagRepository;
use Vaultly\TokenRepository;
use Vaultly\UserSettings;
use Vaultly\Database;
use Vaultly\UserRepository;
use Vaultly\Version;

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
// Unversioned /api/... is an alias of /api/v1/... — both stay live.
if (str_starts_with($path, '/api/v1/')) {
    $path = '/api/' . substr($path, strlen('/api/v1/'));
}
// Trailing slashes are accepted everywhere (Linkding-style URLs).
if (strlen($path) > 1) {
    $path = rtrim($path, '/');
}

// Production hardening: never display PHP errors, force HTTPS, send HSTS.
$bootConfig = Config::load(dirname(__DIR__));
putenv('TRUST_PROXY=' . ($bootConfig['TRUST_PROXY'] ?? ''));
$isProduction = ($bootConfig['APP_ENV'] ?? 'local') === 'production';
ini_set('display_errors', $isProduction ? '0' : '1');
ini_set('log_errors', '1');
ini_set('error_log', dirname(__DIR__) . '/storage/php-errors.log');
// Never a white blank page: log uncaught errors, show a generic 500 instead.
set_exception_handler(static function (Throwable $e): void {
    error_log('Uncaught ' . $e::class . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><title>Error</title><h1>Something went wrong.</h1><p>Please reload the page.</p>';
});
if ($isProduction && !Auth::isHttps() && !in_array(strtok($_SERVER['HTTP_HOST'] ?? '', ':'), ['localhost', '127.0.0.1', '::1'], true)) {
    header('Location: https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
    exit;
}
if (Auth::isHttps()) {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

// Let the built-in server serve real static files (CSS, ...).
if (PHP_SAPI === 'cli-server' && $path !== '/' && is_file(__DIR__ . $path)) {
    return false;
}

// First-run installer: until a .env exists, every request goes to /install.
if (!is_file(dirname(__DIR__) . '/.env') && $path !== '/install') {
    header('Location: /install');
    exit;
}

function render(string $view, array $vars = [], int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    if (session_status() === PHP_SESSION_ACTIVE) {
        $vars += ['user' => Auth::currentUser(), 'csrf' => Auth::csrfToken()];
    }
    extract($vars, EXTR_SKIP);
    require __DIR__ . '/../src/Views/' . $view;
}

// --- First-run installer (only reachable while no .env exists) ---
if ($path === '/install') {
    if (is_file(dirname(__DIR__) . '/.env')) {
        render('not_found.php', [], 404);
        exit;
    }
    // CSRF token for the install form. No MySQL session exists yet (the
    // database is not configured), so use a plain PHP session here only;
    // it is destroyed before the redirect to /login so Auth::start() can
    // take over with the MySQL-backed handler on the next request.
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['install_csrf'])) {
        $_SESSION['install_csrf'] = bin2hex(random_bytes(32));
    }
    $showInstall = static function (?string $error, array $values = []): void {
        render('install.php', ['error' => $error, 'values' => $values, 'csrf' => $_SESSION['install_csrf'] ?? '']);
        exit;
    };
    if ($method === 'GET') {
        $scheme = Auth::isHttps() ? 'https' : 'http';
        $showInstall(null, ['app_url' => $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')]);
    }
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['install_csrf'] ?? '', $_POST['csrf'])) {
        $showInstall('Invalid form. Please try again.', []);
    }
    $values = [
        'app_url' => trim((string) ($_POST['app_url'] ?? '')),
        'db_host' => trim((string) ($_POST['db_host'] ?? '')),
        'db_port' => trim((string) ($_POST['db_port'] ?? '3306')),
        'db_name' => trim((string) ($_POST['db_name'] ?? '')),
        'db_user' => trim((string) ($_POST['db_user'] ?? '')),
        'admin_username' => trim((string) ($_POST['admin_username'] ?? '')),
    ];
    $dbPass = (string) ($_POST['db_pass'] ?? '');
    $adminPass = (string) ($_POST['admin_password'] ?? '');
    if ($values['app_url'] !== '' && filter_var($values['app_url'], FILTER_VALIDATE_URL) === false) {
        $showInstall('The base URL is not a valid URL.', $values);
    }
    if ($values['db_host'] === '' || $values['db_name'] === '' || $values['db_user'] === '') {
        $showInstall('Database host, name and user are required.', $values);
    }
    // Keep DSN components free of ';' and other separators so they cannot
    // inject extra connection options.
    if (!preg_match('/^[A-Za-z0-9._-]+$/', $values['db_host'])
        || !preg_match('/^[A-Za-z0-9_]+$/', $values['db_name'])
        || !preg_match('/^[A-Za-z0-9_.-]+$/', $values['db_user'])) {
        $showInstall('Database host, name and user contain invalid characters.', $values);
    }
    if (!ctype_digit($values['db_port']) || (int) $values['db_port'] < 1 || (int) $values['db_port'] > 65535) {
        $showInstall('The database port must be a number between 1 and 65535.', $values);
    }
    if ($values['admin_username'] === '' || strlen($values['admin_username']) > 50) {
        $showInstall('The admin username must be 1 to 50 characters.', $values);
    }
    if (strlen($adminPass) < 12 || $adminPass !== (string) ($_POST['admin_password_confirm'] ?? '')) {
        $showInstall('The admin password must be at least 12 characters and match its confirmation.', $values);
    }
    try {
        $pdo = new PDO(
            'mysql:host=' . $values['db_host'] . ';port=' . $values['db_port'] . ';dbname=' . $values['db_name'] . ';charset=utf8mb4',
            $values['db_user'], $dbPass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]
        );
    } catch (Throwable) {
        $showInstall('Installation failed: the database connection did not succeed. Check the credentials and try again.', $values);
    }
    try {
        // Idempotent: re-running the installer after a partial failure is safe.
        $schema = (string) file_get_contents(dirname(__DIR__) . '/database/schema.sql');
        foreach (array_filter(array_map('trim', preg_split('/;\s*\n/', $schema) ?: [])) as $statement) {
            $pdo->exec($statement);
        }
        if (UserRepository::findByUsername($pdo, $values['admin_username']) === null) {
            UserRepository::create($pdo, $values['admin_username'], $adminPass, 'admin');
        }
    } catch (Throwable) {
        $showInstall('Installation failed: the database schema setup did not succeed. Check the credentials and try again.', $values);
    }
    // Write .env only once the schema and admin account exist: the router
    // treats an existing .env as "installed", so writing it earlier would
    // lock the installer out after a failed schema step.
    $env = [
        'APP_ENV' => 'production',
        'APP_URL' => $values['app_url'],
        'DB_HOST' => $values['db_host'],
        'DB_PORT' => $values['db_port'],
        'DB_NAME' => $values['db_name'],
        'DB_USER' => $values['db_user'],
        'DB_PASS' => $dbPass,
    ];
    $lines = [];
    foreach ($env as $key => $value) {
        $lines[] = $key . '=' . json_encode($value);
    }
    if (@file_put_contents(dirname(__DIR__) . '/.env', implode("\n", $lines) . "\n") === false) {
        $showInstall('Installation failed: the .env file could not be written. Check directory permissions.', $values);
    }
    @chmod(dirname(__DIR__) . '/.env', 0600);
    // Drop the installer-only session so the login request starts clean.
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => $params['path'], 'domain' => $params['domain'] ?? '', 'secure' => (bool) $params['secure'], 'httponly' => (bool) $params['httponly'], 'samesite' => 'Lax']);
    }
    session_destroy();
    redirect('/login');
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
if ($method === 'GET' && $path === '/api/health') {
    try {
        Database::pdo(Config::load(dirname(__DIR__)))->query('SELECT 1');
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'ok']);
    } catch (Throwable) {
        jsonError(503, 'db_unavailable', 'Database unavailable');
    }
    exit;
}

// Public shared-bookmarks listing: no login required, same privacy rules as share links.
if ($method === 'GET' && $path === '/shared') {
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    $rows = $pdo->query(
        'SELECT b.id, b.url, b.title, b.description, b.created_at FROM bookmarks b
         WHERE EXISTS (SELECT 1 FROM share_links sl WHERE sl.bookmark_id = b.id AND sl.revoked_at IS NULL)
           AND NOT EXISTS (SELECT 1 FROM user_settings us WHERE us.user_id = b.user_id
                           AND (us.enable_sharing = 0 OR us.enable_public_sharing = 0))
         ORDER BY b.created_at DESC'
    )->fetchAll();
    $bookmarks = [];
    foreach ($rows as $row) {
        $tagStmt = $pdo->prepare(
            'SELECT t.name FROM tags t JOIN bookmark_tags bt ON bt.tag_id = t.id
             WHERE bt.bookmark_id = :id ORDER BY t.name'
        );
        $tagStmt->execute(['id' => $row['id']]);
        $bookmarks[] = $row + ['tags' => $tagStmt->fetchAll(PDO::FETCH_COLUMN)];
    }
    render('shared_list.php', ['bookmarks' => $bookmarks, 'user' => null, 'csrf' => '']);
    exit;
}

// Public share link: no login required, shows only title/URL/description/tags.
if ($method === 'GET' && preg_match('#^/s/([a-f0-9]{64})$#', $path, $m)) {
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    $link = ShareRepository::findByToken($pdo, $m[1]);
    $bookmark = null;
    if ($link !== null) {
        $stmt = $pdo->prepare('SELECT * FROM bookmarks WHERE id = :id');
        $stmt->execute(['id' => $link['bookmark_id']]);
        $row = $stmt->fetch();
        $bookmark = $row === false ? null : $row;
        if ($bookmark !== null) {
            $ownerPrefs = UserSettings::getDisplay($pdo, (int) $bookmark['user_id']);
            if (!$ownerPrefs['enable_sharing'] || !$ownerPrefs['enable_public_sharing']) {
                $bookmark = null;
            }
        }
        if ($bookmark !== null) {
            $tagStmt = $pdo->prepare(
                'SELECT t.name FROM tags t JOIN bookmark_tags bt ON bt.tag_id = t.id
                 WHERE bt.bookmark_id = :id ORDER BY t.name'
            );
            $tagStmt->execute(['id' => $link['bookmark_id']]);
            $bookmark['tags'] = $tagStmt->fetchAll(PDO::FETCH_COLUMN);
        }
    }
    if ($bookmark === null) {
        render('not_found.php', [], 404);
        exit;
    }
    render('share_view.php', ['bookmark' => $bookmark]);
    exit;
}

Auth::start(Database::pdo(Config::load(dirname(__DIR__))));

if ($method === 'GET' && $path === '/') {
    redirect(Auth::currentUser() !== null ? '/bookmarks' : '/login');
}

if ($method === 'GET' && $path === '/login') {
    if (Auth::currentUser() !== null) {
        redirect('/bookmarks');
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
        redirect('/bookmarks');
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

/** Returns the logged-in admin, or exits with login redirect / 403. Re-checks the DB via requireUser(). */
function requireAdmin(): array
{
    $user = requireUser();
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

// --- Bookmarks (owner only) ---

function requireUser(): array
{
    // Re-validate against the DB: a session must not outlive its user row.
    $session = Auth::currentUser();
    if ($session === null) {
        redirect('/login');
    }
    $user = UserRepository::findById(Database::pdo(Config::load(dirname(__DIR__))), $session['id']);
    if ($user === null || $user['is_active'] !== 1 || (int) ($user['session_version'] ?? 0) !== (int) ($_SESSION['sv'] ?? -1)) {
        Auth::logout();
        redirect('/login');
    }
    // Idle timeout: 30 days without activity ends the session. Legacy
    // sessions without last_activity start a fresh window from now.
    $now = time();
    if (!isset($_SESSION['last_activity'])) {
        $_SESSION['last_activity'] = $now;
    } elseif (Auth::isIdleExpired($now)) {
        Auth::logout();
        redirect('/login');
    }
    Auth::touchActivity($now);
    return ['id' => $user['id'], 'username' => $user['username'], 'role' => $user['role']];
}

function bookmarkFormValues(array $input): array
{
    return [
        'url' => (string) ($input['url'] ?? ''),
        'title' => (string) ($input['title'] ?? ''),
        'description' => (string) ($input['description'] ?? ''),
        'notes' => (string) ($input['notes'] ?? ''),
        'tags' => (string) ($input['tags'] ?? ''),
        'is_read' => ($input['is_read'] ?? null) === '1',
    ];
}

function bookmarkFromRow(array $row): array
{
    return [
        'url' => $row['url'], 'title' => $row['title'],
        'description' => $row['description'] ?? '', 'notes' => $row['notes'] ?? '',
        'tags' => implode(', ', $row['tags']), 'is_read' => (bool) $row['is_read'],
    ];
}

if ($method === 'GET' && $path === '/bookmarks') {
    $user = requireUser();
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    $filters = [];
    $q = trim((string) ($_GET['q'] ?? ''));
    $rawQ = $q; // kept for redisplay: #tag tokens are parsed out of $q below
    // #tag tokens in the search box become tag filters; the rest stays text search.
    if (preg_match_all('/#([\p{L}\p{N}_-]+)/u', $q, $m)) {
        $filters['tags'] = $m[1];
        $q = trim((string) preg_replace('/#\S+/', '', $q));
    }
    if (UserSettings::getDisplay($pdo, $user['id'])['tag_search'] === 'lax' && $q !== '') {
        // Lax mode: words matching an existing tag name become tag filters.
        $knownTags = array_map('strtolower', array_column(BookmarkRepository::tagsForUser($pdo, $user['id']), 'name'));
        $words = preg_split('/\s+/', $q) ?: [];
        $kept = [];
        foreach ($words as $word) {
            if (in_array(strtolower($word), $knownTags, true)) {
                $filters['tags'][] = $word;
            } else {
                $kept[] = $word;
            }
        }
        $q = trim(implode(' ', $kept));
    }
    // Repeated tag= parameters select several tags (AND semantics).
    $tagParam = $_GET['tag'] ?? null;
    if (is_array($tagParam)) {
        foreach ($tagParam as $t) {
            if (trim((string) $t) !== '') {
                $filters['tags'][] = trim((string) $t);
            }
        }
    } elseif (trim((string) $tagParam) !== '') {
        $filters['tags'][] = trim((string) $tagParam);
    }
    $filters['tags'] = array_values(array_unique($filters['tags'] ?? []));
    if ($q !== '') {
        $filters['q'] = $q;
    }
    if (in_array($_GET['is_read'] ?? null, ['0', '1'], true)) {
        $filters['is_read'] = (int) $_GET['is_read'];
    }
    if (in_array($_GET['shared'] ?? null, ['all', 'shared', 'not_shared'], true)) {
        $filters['shared'] = $_GET['shared'];
    }
    if (in_array($_GET['sort'] ?? null, ['newest', 'oldest', 'title'], true)) {
        $filters['sort'] = $_GET['sort'];
    }
    if (in_array($_GET['archived'] ?? null, ['archived', 'all'], true)) {
        $filters['archived'] = $_GET['archived'];
    }
    if (($_GET['untagged'] ?? '') === '1') {
        $filters['untagged'] = true;
    }
    if (($_GET['save_default'] ?? '') === '1' && isset($filters['sort'], $filters['shared'])) {
        $defaults = ['sort' => $filters['sort'], 'shared' => $filters['shared']];
        if (isset($filters['is_read'])) {
            $defaults['is_read'] = $filters['is_read'];
        }
        UserSettings::save($pdo, $user['id'], $defaults);
    } else {
        // Fill in only the parameters missing from the URL, so a tag or
        // search click still respects the configured sort/read/shared defaults.
        $prefs = UserSettings::get($pdo, $user['id']);
        $filters['sort'] ??= $prefs['sort'];
        $filters['shared'] ??= $prefs['shared'];
        if (!isset($filters['is_read']) && $prefs['is_read'] !== null) {
            $filters['is_read'] = $prefs['is_read'];
        }
    }
    $filters['sort'] ??= 'newest';
    $filters['shared'] ??= 'all';
    renderBookmarkList($pdo, $user, $filters, max(1, (int) ($_GET['page'] ?? 1)), null, $rawQ);
    exit;
}

function renderBookmarkList(PDO $pdo, array $user, array $filters, int $page, ?int $activeBundle = null, ?string $rawQ = null): void
{
    $perPage = UserSettings::getDisplay($pdo, $user['id'])['per_page'];
    $total = BookmarkRepository::countFor($pdo, $user['id'], $filters);
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min($page, $pages);
    $displayFilters = [
        'q' => $filters['q'] ?? '', 'raw_q' => $rawQ, 'tags' => $filters['tags'] ?? [],
        'is_read' => isset($filters['is_read']) ? (string) $filters['is_read'] : '',
        'sort' => $filters['sort'] ?? 'newest', 'shared' => $filters['shared'] ?? 'all', 'page' => $page,
        'archived' => $filters['archived'] ?? 'active', 'untagged' => !empty($filters['untagged']) ? '1' : '',
    ];
    $bookmarks = BookmarkRepository::listFor($pdo, $user['id'], $filters, $perPage, ($page - 1) * $perPage);
    $faviconMode = UserSettings::get($pdo, $user['id'])['favicon_mode'];
    foreach ($bookmarks as &$b) {
        $host = (string) (parse_url($b['url'], PHP_URL_HOST) ?? '');
        // Local mode: only show already-cached favicons; misses get a
        // placeholder and are fetched in the background by /favicons/warm.
        $b['favicon'] = $faviconMode === 'local' && !FaviconCache::has($user['id'], $host)
            ? null
            : FaviconCache::url($user['id'], $host, $faviconMode);
        $b['favicon_missing'] = $faviconMode === 'local' && $b['favicon'] === null && $host !== '';
    }
    unset($b);
    // User-selected tags (repeated tag= params and #tag tokens in q), used
    // for the sidebar's selected-tags row and for preserving the view.
    $selectedTags = [];
    $tagParam = $_GET['tag'] ?? null;
    if (is_array($tagParam)) {
        foreach ($tagParam as $t) {
            if (trim((string) $t) !== '') {
                $selectedTags[] = trim((string) $t);
            }
        }
    } elseif (trim((string) $tagParam) !== '') {
        $selectedTags[] = trim((string) $tagParam);
    }
    if (preg_match_all('/#([\p{L}\p{N}_-]+)/u', (string) ($_GET['q'] ?? ''), $m)) {
        $selectedTags = array_merge($selectedTags, $m[1]);
    }
    $selectedTags = array_values(array_unique($selectedTags));
    // Preserve the current filter state so entry actions return to the same view.
    if ($activeBundle !== null) {
        // Only user-selected tags belong in the URL: the bundle's own
        // criteria come from the bundle id, and re-adding its required
        // tags as tag[] params would show them as user selections.
        $qs = [];
        foreach ($selectedTags as $tag) {
            $qs[] = 'tag[]=' . urlencode($tag);
        }
        if (($displayFilters['page'] ?? 1) > 1) {
            $qs[] = 'page=' . $displayFilters['page'];
        }
        $back = '/bundles/' . $activeBundle . ($qs !== [] ? '?' . implode('&', $qs) : '');
    } else {
        $qs = [];
        if (($displayFilters['q'] ?? '') !== '') {
            $qs[] = 'q=' . urlencode($displayFilters['q']);
        }
        foreach ($displayFilters['tags'] ?? [] as $tag) {
            $qs[] = 'tag[]=' . urlencode($tag);
        }
        if (($displayFilters['is_read'] ?? '') !== '') {
            $qs[] = 'is_read=' . $displayFilters['is_read'];
        }
        if (($displayFilters['sort'] ?? 'newest') !== 'newest') {
            $qs[] = 'sort=' . $displayFilters['sort'];
        }
        if (($displayFilters['shared'] ?? 'all') !== 'all') {
            $qs[] = 'shared=' . $displayFilters['shared'];
        }
        if (($displayFilters['archived'] ?? 'active') !== 'active') {
            $qs[] = 'archived=' . $displayFilters['archived'];
        }
        if (!empty($displayFilters['untagged'])) {
            $qs[] = 'untagged=1';
        }
        if (($displayFilters['page'] ?? 1) > 1) {
            $qs[] = 'page=' . $displayFilters['page'];
        }
        $back = '/bookmarks' . ($qs !== [] ? '?' . implode('&', $qs) : '');
    }
    // Sidebar tags: only tags of the currently displayed (fully filtered)
    // set, minus the tags already applied. Selected tags are shown at the top.
    $availableTags = array_values(array_filter(
        BookmarkRepository::tagsForFilter($pdo, $user['id'], $filters),
        static fn(array $t): bool => !in_array($t['name'], $filters['tags'] ?? [], true)
    ));
    // Tag links keep the current view (bundle, search, sort, ...) and only
    // add/remove the tag; pagination resets.
    $basePath = $activeBundle !== null ? '/bundles/' . $activeBundle : '/bookmarks';
    $baseQuery = $_GET;
    unset($baseQuery['page']);
    $tagBaseUrl = $basePath . ($baseQuery !== [] ? '?' . http_build_query($baseQuery) : '');
    $selectedTagUrls = [];
    foreach ($selectedTags as $tag) {
        $q = $baseQuery;
        $tags = $q['tag'] ?? null;
        if (is_array($tags)) {
            $k = array_search($tag, $tags, true);
            if ($k !== false) {
                unset($tags[$k]);
                $tags = array_values($tags);
            }
            if ($tags === []) {
                unset($q['tag']);
            } else {
                $q['tag'] = $tags;
            }
        } elseif ((string) $tags === $tag) {
            unset($q['tag']);
        }
        if (isset($q['q'])) {
            $q['q'] = trim((string) preg_replace('/#' . preg_quote($tag, '/') . '(?![\p{L}\p{N}_-])/iu', '', $q['q']));
            if ($q['q'] === '') {
                unset($q['q']);
            }
        }
        $selectedTagUrls[$tag] = $basePath . ($q !== [] ? '?' . http_build_query($q) : '');
    }
    render('bookmarks.php', [
        'bookmarks' => $bookmarks,
        'prefs' => UserSettings::getDisplay($pdo, $user['id']),
        'back' => $back,
        'filters' => $displayFilters,
        'raw_q' => $rawQ,
        'tags' => $availableTags,
        'selected_tags' => $selectedTags,
        'selected_tag_urls' => $selectedTagUrls,
        'tag_base_url' => $tagBaseUrl,
        'bundles' => BundleRepository::listForUser($pdo, $user['id']),
        'active_bundle' => $activeBundle,
        'page' => $page, 'pages' => $pages,
    ]);
}

// --- Settings ---

if ($method === 'GET' && $path === '/settings') {
    $user = requireUser();
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    $base = rtrim(Config::load(dirname(__DIR__))['APP_URL'] ?? '', '/');
    if ($base === '') {
        $base = (Auth::isHttps() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    }
    render('settings.php', [
        'prefs' => UserSettings::getDisplay($pdo, $user['id']),
        'tokens' => TokenRepository::listForUser($pdo, $user['id']),
        'error' => null,
        'baseUrl' => $base,
        'version' => Version::VERSION,
    ]);
    exit;
}

if ($method === 'POST' && $path === '/settings') {
    $user = requireUser();
    if (!Auth::validateCsrf($_POST['csrf'] ?? null)) {
        render('forbidden.php', [], 403);
        exit;
    }
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    $actions = array_values(array_intersect(['view', 'edit', 'archive', 'remove'], (array) ($_POST['actions'] ?? [])));
    UserSettings::saveDisplay($pdo, $user['id'], [
        'favicon_mode' => in_array($_POST['favicon_mode'] ?? null, ['local', 'fallback', 'none'], true) ? $_POST['favicon_mode'] : 'local',
        'theme' => in_array($_POST['theme'] ?? null, ['auto', 'light', 'dark'], true) ? $_POST['theme'] : 'auto',
        'date_format' => in_array($_POST['date_format'] ?? null, ['absolute', 'relative', 'hidden'], true) ? $_POST['date_format'] : 'absolute',
        'description_layout' => in_array($_POST['description_layout'] ?? null, ['inline', 'separate'], true) ? $_POST['description_layout'] : 'inline',
        'show_url' => ($_POST['show_url'] ?? '') === '1',
        'show_notes' => ($_POST['show_notes'] ?? '') === '1',
        'actions' => $actions,
        'open_in' => in_array($_POST['open_in'] ?? null, ['new', 'same'], true) ? $_POST['open_in'] : 'new',
        'per_page' => (int) ($_POST['per_page'] ?? 25),
        'sticky_pagination' => ($_POST['sticky_pagination'] ?? '') === '1',
        'hide_bundles' => ($_POST['hide_bundles'] ?? '') === '1',
        'tag_search' => in_array($_POST['tag_search'] ?? null, ['strict', 'lax'], true) ? $_POST['tag_search'] : 'strict',
        'collapse_side_panel' => ($_POST['collapse_side_panel'] ?? '') === '1',
        'tag_grouping' => in_array($_POST['tag_grouping'] ?? null, ['disabled', 'alphabetical'], true) ? $_POST['tag_grouping'] : 'disabled',
        'auto_tagging' => (string) ($_POST['auto_tagging'] ?? ''),
        'enable_sharing' => ($_POST['enable_sharing'] ?? '') === '1',
        'enable_public_sharing' => ($_POST['enable_public_sharing'] ?? '') === '1',
        'unread_by_default' => ($_POST['unread_by_default'] ?? '') === '1',
        'shared_by_default' => ($_POST['shared_by_default'] ?? '') === '1',
    ]);
    setcookie('collapse_panel', ($_POST['collapse_side_panel'] ?? '') === '1' ? '1' : '0', time() + 86400 * 365, '/', '', Auth::isHttps(), false);
    // Theme rides in a cookie so the layout can apply it before any DB work.
    setcookie('theme', $_POST['theme'] ?? 'auto', time() + 86400 * 365, '/', '', Auth::isHttps(), false);
    redirect('/settings');
}

if ($method === 'GET' && $path === '/settings/password') {
    requireUser();
    render('password_change.php', ['error' => null, 'done' => false]);
    exit;
}

if ($method === 'POST' && $path === '/settings/password') {
    $user = requireUser();
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    $fail = static function (string $msg): void {
        render('password_change.php', ['error' => $msg, 'done' => false], 400);
    };
    if (!Auth::validateCsrf($_POST['csrf'] ?? null)) {
        render('forbidden.php', [], 403);
        exit;
    }
    $row = UserRepository::findById($pdo, $user['id']);
    if ($row === null || !password_verify((string) ($_POST['current'] ?? ''), $row['password_hash'])) {
        $fail('Current password is incorrect.');
        exit;
    }
    $new = (string) ($_POST['new'] ?? '');
    if (strlen($new) < 12) {
        $fail('New password must be at least 12 characters.');
        exit;
    }
    if ($new !== (string) ($_POST['confirm'] ?? '')) {
        $fail('New passwords do not match.');
        exit;
    }
    UserRepository::setPassword($pdo, $user['id'], $new);
    // Lock out anything stolen: fresh session, all API tokens revoked.
    TokenRepository::revokeAllForUser($pdo, $user['id']);
    session_regenerate_id(true);
    $_SESSION['sv'] = (int) (UserRepository::findById($pdo, $user['id'])['session_version'] ?? 0);
    $_SESSION['csrf'] = bin2hex(random_bytes(32)); // rotate CSRF with the session
    render('password_change.php', ['error' => null, 'done' => true]);
    exit;
}

if ($method === 'POST' && $path === '/favicons/warm') {
    $user = requireUser();
    $body = json_decode((string) file_get_contents('php://input'), true) ?: [];
    if (!Auth::validateCsrf($body['csrf'] ?? null)) {
        jsonError(403, 'forbidden', 'Invalid CSRF token.');
    }
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    if (UserSettings::get($pdo, $user['id'])['favicon_mode'] !== 'local') {
        jsonError(400, 'invalid_input', 'Warm-up only applies to local favicon mode.');
    }
    $hosts = array_slice(array_values(array_filter(array_map(
        static fn($h) => is_string($h) ? strtolower(trim($h)) : null,
        (array) ($body['hosts'] ?? [])
    ))), 0, 20);
    // Time-boxed: fetch as many as possible, the client retries the rest.
    $deadline = microtime(true) + 8;
    $cached = [];
    $processed = [];
    foreach ($hosts as $host) {
        if ($host === '' || microtime(true) > $deadline) {
            break;
        }
        $processed[] = $host;
        if (FaviconCache::ensure($user['id'], $host) !== null) {
            $cached[] = $host;
        }
    }
    apiJson(200, ['cached' => $cached, 'processed' => $processed]);
}

if ($method === 'GET' && preg_match('#^/favicons/(\d+)/(.+)$#', $path, $m)) {
    $user = requireUser();
    if ((int) $m[1] !== $user['id']) {
        render('not_found.php', [], 404);
        exit;
    }
    // Fetched lazily here, not during list rendering, so pages never block.
    $file = FaviconCache::ensure($user['id'], urldecode($m[2]));
    if ($file === null || !is_file($file) || str_ends_with($file, '.miss')) {
        render('not_found.php', [], 404);
        exit;
    }
    $types = ['ico' => 'image/x-icon', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp', 'jpg' => 'image/jpeg'];
    header('Content-Type: ' . ($types[pathinfo($file, PATHINFO_EXTENSION)] ?? 'application/octet-stream'));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=86400');
    readfile($file);
    exit;
}

/** Only internal list pages may be a post-action redirect target. */
function safeBack(?string $back): string
{
    return is_string($back) && preg_match('~^/(?:bookmarks|bundles/\d+)(?:\?.*)?$~', $back) === 1 ? $back : '/bookmarks';
}

/** Allowlisted redirect target for tag actions: only /tags with its own filter params. */
function safeTagsBack(?string $back): string
{
    if (!is_string($back) || !str_starts_with($back, '/tags')) {
        return '/tags';
    }
    $parts = parse_url($back);
    if (($parts['path'] ?? '') !== '/tags') {
        return '/tags';
    }
    parse_str($parts['query'] ?? '', $query);
    $allowed = array_intersect_key($query, array_flip(['q', 'unused_only', 'sort']));
    if ($allowed === []) {
        return '/tags';
    }
    return '/tags?' . http_build_query($allowed);
}

if ($method === 'GET' && $path === '/bookmarks/suggest') {
    $user = requireUser();
    $q = trim((string) ($_GET['q'] ?? ''));
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    $results = $q === '' ? [] : array_map(static fn(array $b): array => [
        'id' => (int) $b['id'], 'title' => $b['title'], 'url' => $b['url'],
    ], BookmarkRepository::listFor($pdo, $user['id'], ['q' => $q], 5));
    apiJson(200, ['bookmarks' => $results]);
}

if ($method === 'GET' && $path === '/bookmarks/metadata') {
    $user = requireUser();
    $url = trim((string) ($_GET['url'] ?? ''));
    if (filter_var($url, FILTER_VALIDATE_URL) === false) {
        jsonError(400, 'invalid_input', 'URL must be a valid URL.');
    }
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    $found = BookmarkRepository::findByUrl($pdo, $user['id'], $url);
    // On the edit page the bookmark's own URL is not a duplicate.
    $duplicate = $found !== null && (int) ($found['id'] ?? 0) !== (int) ($_GET['exclude'] ?? 0);
    apiJson(200, [
        ...MetadataFetcher::fetch($url),
        'duplicate' => $duplicate,
    ]);
}

if ($method === 'GET' && $path === '/bookmarks/new') {
    $user = requireUser();
    $prefs = UserSettings::getDisplay(Database::pdo(Config::load(dirname(__DIR__))), $user['id']);
    $values = ['is_read' => $prefs['unread_by_default'] ? 0 : 1, 'shared' => $prefs['shared_by_default']];
    foreach (['url', 'title', 'description'] as $key) { // bookmarklet prefill
        if (is_string($_GET[$key] ?? null) && $_GET[$key] !== '') {
            $values[$key] = substr($_GET[$key], 0, $key === 'url' ? 2048 : 255);
        }
    }
    render('bookmark_form.php', ['tagSuggestions' => array_column(BookmarkRepository::tagsForUser(Database::pdo(Config::load(dirname(__DIR__))), $user['id']), 'name'), 'bookmark' => null, 'action' => '/bookmarks', 'values' => $values, 'error' => null, 'csrf' => Auth::csrfToken(), 'sharing_enabled' => $prefs['enable_sharing'], 'bookmarklet' => ($_GET['bookmarklet'] ?? '') === '1']);
    exit;
}

if ($method === 'POST' && $path === '/bookmarks') {
    $user = requireUser();
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    $showForm = static function (?string $error, int $status = 200) use ($pdo, $user): void {
        render('bookmark_form.php', ['tagSuggestions' => array_column(BookmarkRepository::tagsForUser(Database::pdo(Config::load(dirname(__DIR__))), $user['id']), 'name'), 'bookmark' => null, 'action' => '/bookmarks',
            'values' => bookmarkFormValues($_POST), 'error' => $error, 'csrf' => Auth::csrfToken(),
            'sharing_enabled' => UserSettings::getDisplay($pdo, $user['id'])['enable_sharing']], $status);
        exit;
    };
    if (!Auth::validateCsrf($_POST['csrf'] ?? null)) {
        $showForm('Invalid form. Please try again.', 403);
    }
    [$data, $error] = BookmarkRepository::validate($_POST);
    if ($error !== null) {
        $showForm($error, 400);
    }
    if (BookmarkRepository::findByUrl($pdo, $user['id'], $data['url']) !== null) {
        $showForm('You already saved this URL.', 409);
    }
    try {
        $prefs = UserSettings::getDisplay($pdo, $user['id']);
        $rules = AutoTagging::parse($prefs['auto_tagging']);
        $id = BookmarkRepository::create($pdo, $user['id'], $data, null, $rules);
        if (($_POST['shared'] ?? '') === '1' && $prefs['enable_sharing'] && $prefs['enable_public_sharing']) {
            ShareRepository::create($pdo, $id);
        }
    } catch (Throwable $e) {
        $showForm((string) $e->getCode() === '23000' ? 'You already saved this URL.' : 'Could not save bookmark.', (string) $e->getCode() === '23000' ? 409 : 500);
    }
    if (($_POST['bookmarklet'] ?? '') === '1') {
        // Script-opened window: close it so the user returns to their page.
        echo '<!DOCTYPE html><title>Saved</title><script>window.close();</script><p>Saved — this window should close itself.</p>';
        exit;
    }
    redirect('/bookmarks/' . $id);
}

if ($method === 'GET' && preg_match('#^/bookmarks/(\d+)$#', $path, $m)) {
    $user = requireUser();
    $bookmark = BookmarkRepository::findById(Database::pdo(Config::load(dirname(__DIR__))), (int) $m[1], $user['id']);
    if ($bookmark === null) {
        render('not_found.php', [], 404);
        exit;
    }
    render('bookmark_view.php', [
        'bookmark' => $bookmark,
        'csrf' => Auth::csrfToken(),
        'back' => safeBack($_GET['back'] ?? null),
        'has_share' => ShareRepository::hasActive(Database::pdo(Config::load(dirname(__DIR__))), (int) $m[1]),
        'sharing_enabled' => UserSettings::getDisplay(Database::pdo(Config::load(dirname(__DIR__))), $user['id'])['enable_sharing'],
    ]);
    exit;
}

if ($method === 'GET' && preg_match('#^/bookmarks/(\d+)/edit$#', $path, $m)) {
    $user = requireUser();
    $bookmark = BookmarkRepository::findById(Database::pdo(Config::load(dirname(__DIR__))), (int) $m[1], $user['id']);
    if ($bookmark === null) {
        render('not_found.php', [], 404);
        exit;
    }
    render('bookmark_form.php', ['tagSuggestions' => array_column(BookmarkRepository::tagsForUser(Database::pdo(Config::load(dirname(__DIR__))), $user['id']), 'name'), 'bookmark' => $bookmark, 'action' => '/bookmarks/' . $m[1] . '/update',
        'values' => array_merge(bookmarkFromRow($bookmark), ['shared' => ShareRepository::hasActive(Database::pdo(Config::load(dirname(__DIR__))), (int) $m[1])]), 'error' => null, 'csrf' => Auth::csrfToken(),
        'back' => safeBack($_GET['back'] ?? null),
        'sharing_enabled' => UserSettings::getDisplay(Database::pdo(Config::load(dirname(__DIR__))), $user['id'])['enable_sharing']]);
    exit;
}

if ($method === 'POST' && preg_match('#^/bookmarks/(\d+)/update$#', $path, $m)) {
    $user = requireUser();
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    $bookmark = BookmarkRepository::findById($pdo, (int) $m[1], $user['id']);
    if ($bookmark === null) {
        render('not_found.php', [], 404);
        exit;
    }
    $showForm = static function (?string $error, int $status = 200) use ($bookmark, $m, $pdo, $user): void {
        render('bookmark_form.php', ['tagSuggestions' => array_column(BookmarkRepository::tagsForUser(Database::pdo(Config::load(dirname(__DIR__))), $user['id']), 'name'), 'bookmark' => $bookmark, 'action' => '/bookmarks/' . $m[1] . '/update',
            'values' => bookmarkFormValues($_POST), 'error' => $error, 'csrf' => Auth::csrfToken(),
            'back' => safeBack($_POST['back'] ?? null),
            'sharing_enabled' => UserSettings::getDisplay($pdo, $user['id'])['enable_sharing']], $status);
        exit;
    };
    if (!Auth::validateCsrf($_POST['csrf'] ?? null)) {
        $showForm('Invalid form. Please try again.', 403);
    }
    [$data, $error] = BookmarkRepository::validate($_POST);
    if ($error !== null) {
        $showForm($error, 400);
    }
    $dup = BookmarkRepository::findByUrl($pdo, $user['id'], $data['url']);
    if ($dup !== null && (int) $dup['id'] !== (int) $m[1]) {
        $showForm('You already saved this URL.', 409);
    }
    try {
        BookmarkRepository::update($pdo, (int) $m[1], $user['id'], $data);
        $prefs = UserSettings::getDisplay($pdo, $user['id']);
        if ($prefs['enable_sharing'] && $prefs['enable_public_sharing']) {
            if (($_POST['shared'] ?? '') === '1' && !ShareRepository::hasActive($pdo, (int) $m[1])) {
                ShareRepository::create($pdo, (int) $m[1]);
            } elseif (($_POST['shared'] ?? '') !== '1' && ShareRepository::hasActive($pdo, (int) $m[1])) {
                ShareRepository::revoke($pdo, (int) $m[1]);
            }
        }
    } catch (Throwable $e) {
        $showForm((string) $e->getCode() === '23000' ? 'You already saved this URL.' : 'Could not save bookmark.', (string) $e->getCode() === '23000' ? 409 : 500);
    }
    // Return to the filtered list (bundle, tags, ...) when one was supplied;
    // otherwise keep the previous behaviour of landing on the view page.
    redirect(!empty($_POST['back']) ? safeBack($_POST['back']) : '/bookmarks/' . $m[1]);
}

if ($method === 'POST' && $path === '/bookmarks/bulk') {
    $user = requireUser();
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    if (!Auth::validateCsrf($_POST['csrf'] ?? null)) {
        render('forbidden.php', [], 403);
        exit;
    }
    $action = $_POST['action'] ?? '';
    $ids = array_values(array_unique(array_map('intval', (array) ($_POST['ids'] ?? []))));
    if (!in_array($action, ['archive', 'unarchive', 'delete', 'mark_read', 'mark_unread', 'refresh', 'add_tags', 'remove_tags'], true) || $ids === []) {
        render('not_found.php', [], 400);
        exit;
    }
    $tagNames = [];
    if ($action === 'add_tags' || $action === 'remove_tags') {
        foreach (explode(',', (string) ($_POST['tags'] ?? '')) as $raw) {
            $name = trim($raw);
            if ($name !== '' && strlen($name) <= 100 && !preg_match('/[\x00-\x1F|]/', $name) && !in_array($name, $tagNames, true)) {
                $tagNames[] = $name;
            }
        }
        if ($tagNames === []) {
            render('not_found.php', [], 400);
            exit;
        }
    }
    $done = 0;
    $failed = 0;
    foreach ($ids as $id) {
        if (BookmarkRepository::findById($pdo, $id, $user['id']) === null) {
            $failed++;
            continue;
        }
        try {
        match ($action) {
            'archive' => BookmarkRepository::setArchived($pdo, $id, $user['id'], true),
            'unarchive' => BookmarkRepository::setArchived($pdo, $id, $user['id'], false),
            'delete' => BookmarkRepository::delete($pdo, $id, $user['id']),
            'mark_read' => BookmarkRepository::setRead($pdo, $id, $user['id'], true),
            'mark_unread' => BookmarkRepository::setRead($pdo, $id, $user['id'], false),
            'refresh' => (function () use ($pdo, $id, $user) {
                BookmarkRepository::refreshMetadata($pdo, $id, $user['id']);
                $row = BookmarkRepository::findById($pdo, $id, $user['id']);
                if ($row !== null) {
                    FaviconCache::invalidate($user['id'], (string) (parse_url($row['url'], PHP_URL_HOST) ?? ''));
                }
            })(),
            'add_tags' => BookmarkRepository::addTags($pdo, $id, $user['id'], $tagNames),
            'remove_tags' => BookmarkRepository::removeTags($pdo, $id, $user['id'], $tagNames),
        };
        } catch (Throwable) {
            // One bad item must not abort the whole batch.
            $failed++;
            continue;
        }
        $done++;
    }
    $back = safeBack($_POST['back'] ?? null);
    redirect($back . (str_contains($back, '?') ? '&' : '?') . 'bulk_done=' . $done . '&bulk_failed=' . $failed);
}

if ($method === 'POST' && preg_match('#^/bookmarks/(\d+)/delete$#', $path, $m)) {
    $user = requireUser();
    if (!Auth::validateCsrf($_POST['csrf'] ?? null)) {
        render('forbidden.php', [], 403);
        exit;
    }
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    if (BookmarkRepository::findById($pdo, (int) $m[1], $user['id']) === null) {
        render('not_found.php', [], 404);
        exit;
    }
    BookmarkRepository::delete($pdo, (int) $m[1], $user['id']);
    redirect(safeBack($_POST['back'] ?? null));
}

if ($method === 'POST' && preg_match('#^/bookmarks/(\d+)/read$#', $path, $m)) {
    $user = requireUser();
    if (!Auth::validateCsrf($_POST['csrf'] ?? null)) {
        render('forbidden.php', [], 403);
        exit;
    }
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    if (BookmarkRepository::findById($pdo, (int) $m[1], $user['id']) === null) {
        render('not_found.php', [], 404);
        exit;
    }
    BookmarkRepository::setRead($pdo, (int) $m[1], $user['id'], true);
    redirect(safeBack($_POST['back'] ?? null));
}

if ($method === 'POST' && preg_match('#^/bookmarks/(\d+)/archive$#', $path, $m)) {
    $user = requireUser();
    if (!Auth::validateCsrf($_POST['csrf'] ?? null)) {
        render('forbidden.php', [], 403);
        exit;
    }
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    $bookmark = BookmarkRepository::findById($pdo, (int) $m[1], $user['id']);
    if ($bookmark === null) {
        render('not_found.php', [], 404);
        exit;
    }
    BookmarkRepository::setArchived($pdo, (int) $m[1], $user['id'], !(int) $bookmark['is_archived']);
    redirect(safeBack($_POST['back'] ?? null));
}

// --- Import / export (Netscape HTML) ---

if ($method === 'GET' && $path === '/bookmarks/export') {
    $user = requireUser();
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    $bookmarks = BookmarkRepository::listFor($pdo, $user['id'], []);
    $sharedIds = $pdo->query('SELECT DISTINCT sl.bookmark_id FROM share_links sl JOIN bookmarks b ON b.id = sl.bookmark_id WHERE sl.revoked_at IS NULL AND b.user_id = ' . (int) $user['id'])->fetchAll(PDO::FETCH_COLUMN);
    foreach ($bookmarks as &$b) {
        $b['shared'] = in_array($b['id'], $sharedIds, true);
    }
    unset($b);
    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: attachment; filename="vaultly-bookmarks.html"');
    echo NetscapeExport::render($bookmarks);
    exit;
}

if ($method === 'GET' && $path === '/bookmarks/import') {
    requireUser();
    render('import_form.php', ['error' => null, 'csrf' => Auth::csrfToken()]);
    exit;
}

if ($method === 'POST' && $path === '/bookmarks/import') {
    $user = requireUser();
    $showForm = static function (?string $error, int $status = 200): void {
        render('import_form.php', ['error' => $error, 'csrf' => Auth::csrfToken()], $status);
        exit;
    };
    if (!Auth::validateCsrf($_POST['csrf'] ?? null)) {
        $showForm('Invalid form. Please try again.', 403);
    }
    $file = $_FILES['file'] ?? null;
    if ($file === null || !is_uploaded_file($file['tmp_name'] ?? '')) {
        $showForm('Please choose a file to import.', 400);
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $showForm('Upload failed. Please try again.', 400);
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        $showForm('File too large (max 5 MB).', 400);
    }
    $entries = NetscapeImport::parse((string) file_get_contents($file['tmp_name']));
    if ($entries === []) {
        $showForm('No bookmarks found in this file.', 400);
    }
    $prefs = UserSettings::getDisplay(Database::pdo(Config::load(dirname(__DIR__))), $user['id']);
    $sharePublic = ($_POST['import_public'] ?? '') === '1' && $prefs['enable_sharing'] && $prefs['enable_public_sharing'];
    $result = NetscapeImport::import(Database::pdo(Config::load(dirname(__DIR__))), $user['id'], $entries, AutoTagging::parse($prefs['auto_tagging']), $sharePublic);
    render('import_result.php', $result);
    exit;
}

// --- API tokens (web UI) ---

if ($method === 'GET' && $path === '/tokens/new') {
    requireUser();
    render('tokens_new.php', ['values' => [], 'error' => null]);
    exit;
}

if ($method === 'POST' && $path === '/tokens') {
    $user = requireUser();
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    $values = ['name' => trim((string) ($_POST['name'] ?? '')), 'days' => (string) ($_POST['days'] ?? '')];
    if (!Auth::validateCsrf($_POST['csrf'] ?? null)) {
        render('tokens_new.php', ['values' => $values, 'error' => 'Invalid form. Please try again.'], 403);
        exit;
    }
    $days = (int) ($_POST['days'] ?? 0);
    if (!in_array($days, [30, 90, 365], true)) {
        render('tokens_new.php', ['values' => $values, 'error' => 'Invalid expiry.'], 400);
        exit;
    }
    if (strlen($values['name']) > 100) {
        render('tokens_new.php', ['values' => $values, 'error' => 'Token name must be at most 100 characters.'], 400);
        exit;
    }
    $name = trim((string) ($_POST['name'] ?? ''));
    render('token_created.php', ['token' => TokenRepository::create($pdo, $user['id'], $name === '' ? null : $name, $days)]);
    exit;
}

if ($method === 'POST' && preg_match('#^/tokens/(\d+)/revoke$#', $path, $m)) {
    $user = requireUser();
    if (Auth::validateCsrf($_POST['csrf'] ?? null)) {
        TokenRepository::revoke(Database::pdo(Config::load(dirname(__DIR__))), (int) $m[1], $user['id']);
    }
    redirect('/settings');
}

// --- REST API (Bearer token only) ---

function apiUser(PDO $pdo, array $config): array
{
    if (($config['APP_ENV'] ?? 'local') === 'production' && !Auth::isHttps()) {
        jsonError(403, 'forbidden', 'API tokens require HTTPS.');
    }
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    $token = str_starts_with($header, 'Bearer ') ? substr($header, 7)
        : (str_starts_with($header, 'Token ') ? substr($header, 6) : '');
    if ($token === '') {
        jsonError(401, 'unauthorized', 'Missing bearer token.');
    }
    $user = TokenRepository::authenticate($pdo, $token);
    if ($user === null) {
        jsonError(401, 'unauthorized', 'Invalid or expired token.');
    }
    return $user;
}

function apiBody(): array
{
    $decoded = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($decoded)) {
        jsonError(400, 'invalid_json', 'Request body must be a JSON object.');
    }
    return $decoded;
}

function apiJson(int $status, mixed $data): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

function apiResource(array $row): array
{
    $iso = static fn($ts) => $ts === null ? null : date(DATE_ATOM, (int) strtotime((string) $ts));
    return [
        'id' => (int) $row['id'], 'url' => $row['url'], 'title' => $row['title'],
        'description' => $row['description'], 'notes' => $row['notes'],
        'is_read' => (bool) $row['is_read'], 'unread' => !(bool) $row['is_read'],
        'is_archived' => (bool) ($row['is_archived'] ?? false), 'tags' => $row['tags'] ?? [],
        'tag_names' => $row['tags'] ?? [],
        'created_at' => $row['created_at'], 'updated_at' => $row['updated_at'],
        'date_added' => $iso($row['created_at'] ?? null), 'date_modified' => $iso($row['updated_at'] ?? null),
    ];
}

/** Map Linkding-style input fields onto our validate() input. */
function apiNormalizeBody(array $body): array
{
    if (isset($body['tag_names']) && !isset($body['tags'])) {
        $body['tags'] = $body['tag_names'];
    }
    if (array_key_exists('unread', $body) && !array_key_exists('is_read', $body)) {
        $body['is_read'] = $body['unread'] ? 0 : 1;
    }
    return $body;
}

/** Linkding-style list envelope: {count, next, previous, results}. */
function apiEnvelope(string $base, int $count, int $limit, int $offset, array $results): void
{
    $query = static function (int $offset) use ($base, $limit): string {
        $parts = [];
        foreach ($_GET as $k => $v) {
            if (!in_array($k, ['limit', 'offset'], true)) {
                $parts[] = urlencode((string) $k) . '=' . urlencode((string) $v);
            }
        }
        $parts[] = 'limit=' . $limit;
        $parts[] = 'offset=' . $offset;
        return $base . '?' . implode('&', $parts);
    };
    apiJson(200, [
        'count' => $count,
        'next' => ($offset + $limit < $count) ? $query($offset + $limit) : null,
        'previous' => $offset > 0 ? $query(max(0, $offset - $limit)) : null,
        'results' => $results,
    ]);
}

function apiBaseUrl(): string
{
    return (Auth::isHttps() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}

if (str_starts_with($path, '/api/tags')) {
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    $user = apiUser($pdo, Config::load(dirname(__DIR__)));
    $tagResource = static fn(array $row): array => ['id' => (int) $row['id'], 'name' => $row['name'], 'date_added' => $row['created_at'] ?? null];

    if ($method === 'GET' && $path === '/api/tags') {
        $limit = max(1, min(500, (int) ($_GET['limit'] ?? 100)));
        $offset = max(0, (int) ($_GET['offset'] ?? 0));
        $all = array_map($tagResource, TagRepository::allForUser($pdo, $user['id']));
        apiEnvelope(apiBaseUrl() . '/api/tags', count($all), $limit, $offset, array_slice($all, $offset, $limit));
    }
    if (preg_match('#^/api/tags/(\d+)$#', $path, $m)) {
        $id = (int) $m[1];
        $tag = TagRepository::findById($pdo, $id, $user['id']);
        if ($tag === null) {
            jsonError(404, 'not_found', 'Tag not found.');
        }
        if ($method === 'GET') {
            apiJson(200, $tagResource($tag));
        }
        if ($method === 'DELETE') {
            TagRepository::delete($pdo, $id, $user['id']);
            apiJson(200, ['deleted' => true]);
        }
        jsonError(405, 'method_not_allowed', 'Method not allowed.');
    }
    if ($method === 'POST' && $path === '/api/tags') {
        $body = apiBody();
        $name = trim((string) ($body['name'] ?? ''));
        if ($name === '' || strlen($name) > 100 || preg_match('/[\x00-\x1F|]/', $name)) {
            jsonError(400, 'invalid_input', 'A valid name is required.');
        }
        try {
            $id = TagRepository::create($pdo, $user['id'], $name);
        } catch (Throwable $e) {
            jsonError(409, 'conflict', 'Tag already exists.');
        }
        apiJson(201, $tagResource(TagRepository::findById($pdo, $id, $user['id'])));
    }
    jsonError(404, 'not_found', 'Not found.');
}

if (str_starts_with($path, '/api/bundles')) {
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    $user = apiUser($pdo, Config::load(dirname(__DIR__)));
    $bundleResource = static function (array $b): array {
        return [
            'id' => (int) $b['id'], 'name' => $b['name'],
            'search' => $b['search_terms'] ?? '', 'any_tags' => $b['tags_any'] ?? '',
            'all_tags' => $b['tags_required'] ?? '', 'excluded_tags' => $b['tags_excluded'] ?? '',
            'is_read' => $b['is_read'] === null ? null : (int) $b['is_read'],
            'shared' => $b['shared'] ?? 'all', 'sort' => $b['sort'] ?? 'newest',
            'order' => (int) ($b['position'] ?? 0),
            'date_created' => $b['created_at'] ?? null, 'date_modified' => $b['updated_at'] ?? null,
        ];
    };
    $bundleData = static function (array $body): array {
        $words = static function ($v): array {
            if (is_array($v)) {
                return array_values(array_filter(array_map('trim', $v), 'strlen'));
            }
            $parts = preg_split('/\s+/', trim((string) $v));
            return $parts === false ? [] : array_values(array_filter($parts, 'strlen'));
        };
        return [
            'name' => trim((string) ($body['name'] ?? '')),
            'search_terms' => $words($body['search'] ?? ''),
            'tags_any' => $words($body['any_tags'] ?? ''),
            'tags_required' => $words($body['all_tags'] ?? ''),
            'tags_excluded' => $words($body['excluded_tags'] ?? ''),
            'is_read' => in_array($body['is_read'] ?? null, [0, 1, '0', '1', true, false], true)
                ? (int) ($body['is_read'] ? 1 : 0) : null,
            'shared' => in_array($body['shared'] ?? null, ['all', 'shared', 'not_shared'], true) ? $body['shared'] : 'all',
            'sort' => in_array($body['sort'] ?? null, ['newest', 'oldest', 'title'], true) ? $body['sort'] : 'newest',
        ];
    };

    if ($method === 'GET' && $path === '/api/bundles') {
        $limit = max(1, min(500, (int) ($_GET['limit'] ?? 100)));
        $offset = max(0, (int) ($_GET['offset'] ?? 0));
        $all = array_map($bundleResource, BundleRepository::listForUser($pdo, $user['id']));
        apiEnvelope(apiBaseUrl() . '/api/bundles', count($all), $limit, $offset, array_slice($all, $offset, $limit));
    }
    if (preg_match('#^/api/bundles/(\d+)$#', $path, $m)) {
        $id = (int) $m[1];
        $bundle = BundleRepository::findById($pdo, $id, $user['id']);
        if ($bundle === null) {
            jsonError(404, 'not_found', 'Bundle not found.');
        }
        if ($method === 'GET') {
            apiJson(200, $bundleResource($bundle));
        }
        if ($method === 'PUT' || $method === 'PATCH') {
            $body = apiBody();
            $data = $bundleData(array_merge($bundleResource($bundle), $body));
            if ($data['name'] === '' || strlen($data['name']) > 100) {
                jsonError(400, 'invalid_input', 'A name of at most 100 characters is required.');
            }
            BundleRepository::update($pdo, $id, $user['id'], $data);
            apiJson(200, $bundleResource(BundleRepository::findById($pdo, $id, $user['id'])));
        }
        if ($method === 'DELETE') {
            BundleRepository::delete($pdo, $id, $user['id']);
            apiJson(200, ['deleted' => true]);
        }
        jsonError(405, 'method_not_allowed', 'Method not allowed.');
    }
    if ($method === 'POST' && $path === '/api/bundles') {
        $body = apiBody();
        $data = $bundleData($body);
        if ($data['name'] === '' || strlen($data['name']) > 100) {
            jsonError(400, 'invalid_input', 'A name of at most 100 characters is required.');
        }
        $id = BundleRepository::create($pdo, $user['id'], $data);
        apiJson(201, $bundleResource(BundleRepository::findById($pdo, $id, $user['id'])));
    }
    jsonError(404, 'not_found', 'Not found.');
}

if ($method === 'GET' && $path === '/api/user/profile') {
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    $user = apiUser($pdo, Config::load(dirname(__DIR__)));
    $prefs = UserSettings::getDisplay($pdo, $user['id']);
    $search = UserSettings::get($pdo, $user['id']);
    apiJson(200, [
        'theme' => $prefs['theme'],
        'bookmark_date_display' => $prefs['date_format'],
        'bookmark_link_target' => $prefs['open_in'] === 'new' ? '_blank' : '_self',
        'tag_search' => $prefs['tag_search'],
        'enable_sharing' => $prefs['enable_sharing'],
        'enable_public_sharing' => $prefs['enable_public_sharing'],
        'enable_favicons' => $prefs['favicon_mode'] !== 'none',
        'display_url' => $prefs['show_url'],
        'permanent_notes' => $prefs['show_notes'],
        'search_preferences' => [
            'sort' => $search['sort'],
            'shared' => $search['shared'],
            'unread' => $search['is_read'] === null ? 'off' : ($search['is_read'] === 0 ? 'on' : 'off'),
        ],
    ]);
}

if (str_starts_with($path, '/api/bookmarks')) {
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    $user = apiUser($pdo, Config::load(dirname(__DIR__)));

    if ($method === 'GET' && $path === '/api/bookmarks/archived') {
        $limit = max(1, min(500, (int) ($_GET['limit'] ?? 100)));
        $offset = max(0, (int) ($_GET['offset'] ?? 0));
        $filters = ['archived' => 'archived'];
        apiEnvelope(apiBaseUrl() . '/api/bookmarks/archived',
            BookmarkRepository::countFor($pdo, $user['id'], $filters), $limit, $offset,
            array_map('apiResource', BookmarkRepository::listFor($pdo, $user['id'], $filters, $limit, $offset)));
    }

    if ($method === 'GET' && $path === '/api/bookmarks/check') {
        $url = (string) ($_GET['url'] ?? '');
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            jsonError(400, 'invalid_input', 'A valid url parameter is required.');
        }
        $found = BookmarkRepository::findByUrl($pdo, $user['id'], $url);
        $prefs = UserSettings::getDisplay($pdo, $user['id']);
        apiJson(200, [
            'bookmark' => $found === null ? null : apiResource(BookmarkRepository::findById($pdo, (int) $found['id'], $user['id'])),
            'metadata' => MetadataFetcher::fetch($url),
            'auto_tags' => AutoTagging::apply(AutoTagging::parse($prefs['auto_tagging']), $url, []),
        ]);
    }

    if ($method === 'GET' && $path === '/api/bookmarks') {
        $filters = [];
        if (trim((string) ($_GET['q'] ?? '')) !== '') {
            $filters['q'] = trim((string) $_GET['q']);
        }
        if (trim((string) ($_GET['tag'] ?? '')) !== '') {
            $filters['tags'] = [trim((string) $_GET['tag'])];
        }
        if (in_array($_GET['is_read'] ?? null, ['0', '1'], true)) {
            $filters['is_read'] = (int) $_GET['is_read'];
        }
        if (in_array($_GET['shared'] ?? null, ['all', 'shared', 'not_shared'], true)) {
            $filters['shared'] = $_GET['shared'];
        }
        if (in_array($_GET['sort'] ?? null, ['newest', 'oldest', 'title'], true)) {
            $filters['sort'] = $_GET['sort'];
        }
        if (in_array($_GET['archived'] ?? null, ['active', 'archived', 'all'], true)) {
            $filters['archived'] = $_GET['archived'];
        }
        if (($_GET['untagged'] ?? '') === '1') {
            $filters['untagged'] = true;
        }
        foreach (['added_since', 'modified_since'] as $key) {
            if (!empty($_GET[$key]) && ($ts = strtotime((string) $_GET[$key])) !== false) {
                $filters[$key] = date('Y-m-d H:i:s', $ts);
            }
        }
        if (ctype_digit((string) ($_GET['bundle'] ?? ''))) {
            $bundle = BundleRepository::findById($pdo, (int) $_GET['bundle'], $user['id']);
            if ($bundle !== null) {
                $filters = array_merge($filters, BundleRepository::filtersFrom($bundle));
            }
        }
        // Bounded pages: default 100, max 500 (avoid dumping whole collections).
        $limit = max(1, min(500, (int) ($_GET['limit'] ?? 100)));
        $offset = max(0, (int) ($_GET['offset'] ?? 0));
        apiEnvelope(apiBaseUrl() . '/api/bookmarks',
            BookmarkRepository::countFor($pdo, $user['id'], $filters), $limit, $offset,
            array_map('apiResource', BookmarkRepository::listFor($pdo, $user['id'], $filters, $limit, $offset)));
    }

    if ($method === 'POST' && $path === '/api/bookmarks') {
        $body = apiNormalizeBody(apiBody());
        if (empty($body['title']) || empty($body['description'])) {
            if (($_GET['disable_scraping'] ?? '') !== '1') {
                $meta = MetadataFetcher::fetch((string) ($body['url'] ?? ''));
                $body['title'] ??= $meta['title'] ?? '';
                $body['description'] ??= $meta['description'] ?? '';
            }
        }
        [$data, $error] = BookmarkRepository::validate($body);
        if ($error !== null) {
            jsonError(400, 'invalid_input', $error);
        }
        try {
            $prefs = UserSettings::getDisplay($pdo, $user['id']);
            $existing = BookmarkRepository::findByUrl($pdo, $user['id'], $data['url']);
            if ($existing !== null) {
                // Linkding behavior: posting an existing URL updates it instead of erroring.
                $id = (int) $existing['id'];
                $status = 200;
                BookmarkRepository::update($pdo, $id, $user['id'], $data);
            } else {
                $id = BookmarkRepository::create($pdo, $user['id'], $data, null, AutoTagging::parse($prefs['auto_tagging']));
                $status = 201;
            }
            if (array_key_exists('is_archived', $body)) {
                BookmarkRepository::setArchived($pdo, $id, $user['id'], (bool) $body['is_archived']);
            }
            $wantShared = array_key_exists('shared', $body) ? (bool) $body['shared'] : $prefs['shared_by_default'];
            if ($wantShared && $prefs['enable_sharing'] && $prefs['enable_public_sharing']) {
                if (!ShareRepository::hasActive($pdo, $id)) {
                    ShareRepository::create($pdo, $id);
                }
            }
        } catch (Throwable $e) {
            jsonError(500, 'server_error', 'Something went wrong.');
        }
        apiJson($status, apiResource(BookmarkRepository::findById($pdo, $id, $user['id'])));
    }

    if ($method === 'POST' && preg_match('#^/api/bookmarks/(\d+)/(archive|unarchive)$#', $path, $am)) {
        $id = (int) $am[1];
        if (BookmarkRepository::findById($pdo, $id, $user['id']) === null) {
            jsonError(404, 'not_found', 'Bookmark not found.');
        }
        BookmarkRepository::setArchived($pdo, $id, $user['id'], $am[2] === 'archive');
        apiJson(200, apiResource(BookmarkRepository::findById($pdo, $id, $user['id'])));
    }

    if (preg_match('#^/api/bookmarks/(\d+)$#', $path, $m)) {
        $id = (int) $m[1];
        $bookmark = BookmarkRepository::findById($pdo, $id, $user['id']);
        if ($bookmark === null) {
            jsonError(404, 'not_found', 'Bookmark not found.');
        }
        if ($method === 'GET') {
            apiJson(200, apiResource($bookmark));
        }
        if ($method === 'PATCH' || $method === 'PUT') {
            $body = apiNormalizeBody(apiBody());
            if ($method === 'PUT' && empty($body['url'])) {
                jsonError(400, 'invalid_input', 'PUT requires a url.');
            }
            $merged = [
                'url' => $body['url'] ?? $bookmark['url'],
                'title' => $body['title'] ?? $bookmark['title'],
                'description' => $body['description'] ?? $bookmark['description'],
                'notes' => $body['notes'] ?? $bookmark['notes'],
                'is_read' => $body['is_read'] ?? ($bookmark['is_read'] ? 1 : 0),
                'tags' => $body['tags'] ?? $bookmark['tags'],
            ];
            [$data, $error] = BookmarkRepository::validate($merged);
            if ($error !== null) {
                jsonError(400, 'invalid_input', $error);
            }
            $dup = BookmarkRepository::findByUrl($pdo, $user['id'], $data['url']);
            if ($dup !== null && (int) $dup['id'] !== $id) {
                jsonError(409, 'conflict', 'URL already saved.');
            }
            try {
                BookmarkRepository::update($pdo, $id, $user['id'], $data);
                if (array_key_exists('is_archived', $body)) {
                    BookmarkRepository::setArchived($pdo, $id, $user['id'], (bool) $body['is_archived']);
                }
                if (array_key_exists('shared', $body)) {
                    $prefs = UserSettings::getDisplay($pdo, $user['id']);
                    if ($prefs['enable_sharing'] && $prefs['enable_public_sharing']) {
                        if ($body['shared'] && !ShareRepository::hasActive($pdo, $id)) {
                            ShareRepository::create($pdo, $id);
                        } elseif (!$body['shared'] && ShareRepository::hasActive($pdo, $id)) {
                            ShareRepository::revoke($pdo, $id);
                        }
                    }
                }
            } catch (Throwable $e) {
                if ((string) $e->getCode() === '23000') {
                    jsonError(409, 'conflict', 'URL already saved.');
                }
                jsonError(500, 'server_error', 'Something went wrong.');
            }
            apiJson(200, apiResource(BookmarkRepository::findById($pdo, $id, $user['id'])));
        }
        if ($method === 'DELETE') {
            BookmarkRepository::delete($pdo, $id, $user['id']);
            apiJson(200, ['deleted' => true]);
        }
        jsonError(405, 'method_not_allowed', 'Method not allowed.');
    }
    jsonError(404, 'not_found', 'Not found.');
}

if ($method === 'POST' && preg_match('#^/bookmarks/(\d+)/(share|unshare)$#', $path, $m)) {
    $user = requireUser();
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    if (BookmarkRepository::findById($pdo, (int) $m[1], $user['id']) === null) {
        render('not_found.php', [], 404);
        exit;
    }
    if (!Auth::validateCsrf($_POST['csrf'] ?? null)) {
        render('forbidden.php', [], 403);
        exit;
    }
    if (!UserSettings::getDisplay($pdo, $user['id'])['enable_sharing']) {
        render('forbidden.php', [], 403);
        exit;
    }
    if ($m[2] === 'share') {
        $token = ShareRepository::create($pdo, (int) $m[1]);
        $base = rtrim(Config::load(dirname(__DIR__))['APP_URL'] ?? '', '/');
        if ($base === '') {
            $base = (Auth::isHttps() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
        }
        render('share_created.php', [
            'shareUrl' => $base . '/s/' . $token,
            'bookmarkId' => (int) $m[1],
        ]);
    } else {
        ShareRepository::revoke($pdo, (int) $m[1]);
        redirect('/bookmarks/' . $m[1]);
    }
    exit;
}

// --- Bundles (saved filter sets) ---

function parseBundleInput(array $input): array
{
    $name = trim((string) ($input['name'] ?? ''));
    if ($name === '' || strlen($name) > 100) {
        return [[], 'Name is required (max 100 characters).'];
    }
    $isRead = match ($input['is_read'] ?? '') {
        '' => null,
        '0' => 0,
        '1' => 1,
        default => null,
    };
    if (($input['is_read'] ?? '') !== '' && !in_array($input['is_read'], ['0', '1'], true)) {
        return [[], 'Invalid reading state.'];
    }
    if (!in_array($input['shared'] ?? 'all', ['all', 'shared', 'not_shared'], true)) {
        return [[], 'Invalid sharing state.'];
    }
    if (!in_array($input['sort'] ?? 'newest', ['newest', 'oldest', 'title'], true)) {
        return [[], 'Invalid sort order.'];
    }
    $lists = [];
    foreach (['search_terms', 'tags_any', 'tags_required', 'tags_excluded'] as $field) {
        $list = BundleRepository::splitList((string) ($input[$field] ?? ''));
        if (count($list) > 20 || array_filter($list, fn($v) => strlen($v) > 100)) {
            return [[], 'At most 20 entries of max 100 characters per list.'];
        }
        $lists[$field] = $list;
    }
    return [[
        'name' => $name, 'search_terms' => $lists['search_terms'], 'tags_any' => $lists['tags_any'],
        'tags_required' => $lists['tags_required'], 'tags_excluded' => $lists['tags_excluded'],
        'is_read' => $isRead, 'shared' => $input['shared'] ?? 'all', 'sort' => $input['sort'] ?? 'newest',
    ], null];
}

function bundleFormValues(?array $bundle, array $input = []): array
{
    if ($bundle !== null) {
        return [
            'name' => $bundle['name'],
            'search_terms' => implode(', ', BundleRepository::splitList($bundle['search_terms'])),
            'tags_any' => implode(', ', BundleRepository::splitList($bundle['tags_any'])),
            'tags_required' => implode(', ', BundleRepository::splitList($bundle['tags_required'])),
            'tags_excluded' => implode(', ', BundleRepository::splitList($bundle['tags_excluded'])),
            'is_read' => $bundle['is_read'] === null ? '' : (string) $bundle['is_read'],
            'shared' => $bundle['shared'],
            'sort' => $bundle['sort'] ?? 'newest',
        ];
    }
    return [
        'name' => (string) ($input['name'] ?? ''),
        'search_terms' => (string) ($input['search_terms'] ?? ''),
        'tags_any' => (string) ($input['tags_any'] ?? ''),
        'tags_required' => (string) ($input['tags_required'] ?? ''),
        'tags_excluded' => (string) ($input['tags_excluded'] ?? ''),
        'is_read' => (string) ($input['is_read'] ?? ''),
        'shared' => (string) ($input['shared'] ?? 'all'),
        'sort' => (string) ($input['sort'] ?? 'newest'),
    ];
}

if ($method === 'GET' && $path === '/bundles') {
    $user = requireUser();
    render('bundles.php', ['bundles' => BundleRepository::listForUser(Database::pdo(Config::load(dirname(__DIR__))), $user['id'])]);
    exit;
}

if ($method === 'GET' && $path === '/bundles/new') {
    requireUser();
    render('bundle_form.php', ['bundle' => null, 'action' => '/bundles', 'values' => [], 'error' => null]);
    exit;
}

if ($method === 'POST' && $path === '/bundles') {
    $user = requireUser();
    if (!Auth::validateCsrf($_POST['csrf'] ?? null)) {
        render('bundle_form.php', ['bundle' => null, 'action' => '/bundles', 'values' => bundleFormValues(null, $_POST), 'error' => 'Invalid form. Please try again.'], 403);
        exit;
    }
    [$data, $error] = parseBundleInput($_POST);
    if ($error !== null) {
        render('bundle_form.php', ['bundle' => null, 'action' => '/bundles', 'values' => bundleFormValues(null, $_POST), 'error' => $error], 400);
        exit;
    }
    BundleRepository::create(Database::pdo(Config::load(dirname(__DIR__))), $user['id'], $data);
    redirect('/bundles');
}

if ($method === 'GET' && $path === '/bundles/preview') {
    $user = requireUser();
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    $filters = [];
    if (trim((string) ($_GET['search_terms'] ?? '')) !== '') {
        $filters['terms'] = BundleRepository::splitList($_GET['search_terms']);
    }
    if (trim((string) ($_GET['tags_any'] ?? '')) !== '') {
        $filters['any_tags'] = BundleRepository::splitList($_GET['tags_any']);
    }
    if (trim((string) ($_GET['tags_required'] ?? '')) !== '') {
        $filters['tags'] = BundleRepository::splitList($_GET['tags_required']);
    }
    if (trim((string) ($_GET['tags_excluded'] ?? '')) !== '') {
        $filters['exclude_tags'] = BundleRepository::splitList($_GET['tags_excluded']);
    }
    if (in_array($_GET['is_read'] ?? null, ['0', '1'], true)) {
        $filters['is_read'] = (int) $_GET['is_read'];
    }
    if (in_array($_GET['shared'] ?? null, ['all', 'shared', 'not_shared'], true)) {
        $filters['shared'] = $_GET['shared'];
    }
    if (in_array($_GET['sort'] ?? null, ['newest', 'oldest', 'title'], true)) {
        $filters['sort'] = $_GET['sort'];
    }
    apiJson(200, [
        'count' => BookmarkRepository::countFor($pdo, $user['id'], $filters),
        'bookmarks' => array_map(fn($b) => [
            'url' => $b['url'], 'title' => $b['title'], 'description' => $b['description'],
            'created_at' => $b['created_at'],
        ], BookmarkRepository::listFor($pdo, $user['id'], $filters, 8)),
    ]);
}

if ($method === 'GET' && preg_match('#^/bundles/(\d+)$#', $path, $m)) {
    $user = requireUser();
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    $bundle = BundleRepository::findById($pdo, (int) $m[1], $user['id']);
    if ($bundle === null) {
        render('not_found.php', [], 404);
        exit;
    }
    $filters = BundleRepository::filtersFrom($bundle);
    // Tag clicks narrow the bundle further: merge user-selected tags
    // (repeated tag= params and #tag tokens in q) into the bundle filter.
    $tagParam = $_GET['tag'] ?? null;
    if (is_array($tagParam)) {
        foreach ($tagParam as $t) {
            if (trim((string) $t) !== '') {
                $filters['tags'][] = trim((string) $t);
            }
        }
    } elseif (trim((string) $tagParam) !== '') {
        $filters['tags'][] = trim((string) $tagParam);
    }
    if (preg_match_all('/#([\p{L}\p{N}_-]+)/u', (string) ($_GET['q'] ?? ''), $tagMatches)) {
        $filters['tags'] = array_merge($filters['tags'] ?? [], $tagMatches[1]);
    }
    $filters['tags'] = array_values(array_unique($filters['tags'] ?? []));
    renderBookmarkList($pdo, $user, $filters, max(1, (int) ($_GET['page'] ?? 1)), (int) $m[1]);
    exit;
}

if ($method === 'GET' && preg_match('#^/bundles/(\d+)/edit$#', $path, $m)) {
    $user = requireUser();
    $bundle = BundleRepository::findById(Database::pdo(Config::load(dirname(__DIR__))), (int) $m[1], $user['id']);
    if ($bundle === null) {
        render('not_found.php', [], 404);
        exit;
    }
    render('bundle_form.php', ['bundle' => $bundle, 'action' => '/bundles/' . $m[1], 'values' => bundleFormValues($bundle), 'error' => null]);
    exit;
}

if ($method === 'POST' && preg_match('#^/bundles/(\d+)$#', $path, $m)) {
    $user = requireUser();
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    $bundle = BundleRepository::findById($pdo, (int) $m[1], $user['id']);
    if ($bundle === null) {
        render('not_found.php', [], 404);
        exit;
    }
    if (!Auth::validateCsrf($_POST['csrf'] ?? null)) {
        render('bundle_form.php', ['bundle' => $bundle, 'action' => '/bundles/' . $m[1], 'values' => bundleFormValues(null, $_POST), 'error' => 'Invalid form. Please try again.'], 403);
        exit;
    }
    [$data, $error] = parseBundleInput($_POST);
    if ($error !== null) {
        render('bundle_form.php', ['bundle' => $bundle, 'action' => '/bundles/' . $m[1], 'values' => bundleFormValues(null, $_POST), 'error' => $error], 400);
        exit;
    }
    BundleRepository::update($pdo, (int) $m[1], $user['id'], $data);
    redirect('/bundles');
}

if ($method === 'POST' && preg_match('#^/bundles/(\d+)/(delete|move-up|move-down)$#', $path, $m)) {
    $user = requireUser();
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    if (BundleRepository::findById($pdo, (int) $m[1], $user['id']) === null) {
        render('not_found.php', [], 404);
        exit;
    }
    if (!Auth::validateCsrf($_POST['csrf'] ?? null)) {
        render('forbidden.php', [], 403);
        exit;
    }
    match ($m[2]) {
        'delete' => BundleRepository::delete($pdo, (int) $m[1], $user['id']),
        'move-up' => BundleRepository::move($pdo, (int) $m[1], $user['id'], 'up'),
        'move-down' => BundleRepository::move($pdo, (int) $m[1], $user['id'], 'down'),
    };
    redirect('/bundles');
}

// --- Tags (global, counts scoped to the current user) ---

function validateTagName(string $name): ?string
{
    if ($name === '' || strlen($name) > 100 || preg_match('/[\x00-\x1F|]/', $name)) {
        return 'Tag name must be 1-100 characters without control characters or "|".';
    }
    return null;
}

if ($method === 'GET' && $path === '/tags') {
    $user = requireUser();
    $filters = [];
    if (trim((string) ($_GET['q'] ?? '')) !== '') {
        $filters['q'] = trim((string) $_GET['q']);
    }
    if (($_GET['unused_only'] ?? '') === '1') {
        $filters['unused_only'] = true;
    }
    if (in_array($_GET['sort'] ?? null, ['name_asc', 'name_desc', 'count_desc', 'count_asc'], true)) {
        $filters['sort'] = $_GET['sort'];
    }
    render('tags.php', [
        'tags' => TagRepository::allForUser(Database::pdo(Config::load(dirname(__DIR__))), $user['id'], $filters),
        'filters' => $filters,
    ]);
    exit;
}

if ($method === 'GET' && $path === '/tags/new') {
    requireUser();
    render('tag_form.php', ['tag' => null, 'action' => '/tags', 'values' => [], 'error' => null]);
    exit;
}

if ($method === 'POST' && $path === '/tags') {
    $user = requireUser();
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    $name = trim((string) ($_POST['name'] ?? ''));
    $showForm = static function (?string $error, int $status = 200) use ($pdo): void {
        render('tag_form.php', ['tag' => null, 'action' => '/tags', 'values' => ['name' => $name], 'error' => $error], $status);
        exit;
    };
    if (!Auth::validateCsrf($_POST['csrf'] ?? null)) {
        $showForm('Invalid form. Please try again.', 403);
    }
    if (($error = validateTagName($name)) !== null) {
        $showForm($error, 400);
    }
    if (TagRepository::findByName($pdo, $user['id'], $name) !== null) {
        $showForm('A tag with this name already exists.', 409);
    }
    try {
        TagRepository::create($pdo, $user['id'], $name);
    } catch (Throwable) {
        $showForm('A tag with this name already exists.', 409);
    }
    redirect(safeTagsBack($_POST['back'] ?? null));
}

if ($method === 'GET' && preg_match('#^/tags/(\d+)/edit$#', $path, $m)) {
    $user = requireUser();
    $tag = TagRepository::findById(Database::pdo(Config::load(dirname(__DIR__))), (int) $m[1], $user['id']);
    if ($tag === null) {
        render('not_found.php', [], 404);
        exit;
    }
    render('tag_form.php', ['tag' => $tag, 'action' => '/tags/' . $m[1], 'values' => ['name' => $tag['name']], 'error' => null]);
    exit;
}

if ($method === 'POST' && preg_match('#^/tags/(\d+)$#', $path, $m)) {
    $user = requireUser();
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    $tag = TagRepository::findById($pdo, (int) $m[1], $user['id']);
    if ($tag === null) {
        render('not_found.php', [], 404);
        exit;
    }
    $name = trim((string) ($_POST['name'] ?? ''));
    $showForm = static function (?string $error, int $status = 200) use ($tag, $m): void {
        render('tag_form.php', ['tag' => $tag, 'action' => '/tags/' . $m[1], 'values' => ['name' => $name], 'error' => $error], $status);
        exit;
    };
    if (!Auth::validateCsrf($_POST['csrf'] ?? null)) {
        $showForm('Invalid form. Please try again.', 403);
    }
    if (($error = validateTagName($name)) !== null) {
        $showForm($error, 400);
    }
    $existing = TagRepository::findByName($pdo, $user['id'], $name);
    if ($existing !== null && (int) $existing['id'] !== (int) $m[1]) {
        $showForm('A tag with this name already exists.', 409);
    }
    TagRepository::rename($pdo, (int) $m[1], $user['id'], $name);
    redirect(safeTagsBack($_POST['back'] ?? null));
}

if ($method === 'POST' && preg_match('#^/tags/(\d+)/delete$#', $path, $m)) {
    $user = requireUser();
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    if (TagRepository::findById($pdo, (int) $m[1], $user['id']) === null) {
        render('not_found.php', [], 404);
        exit;
    }
    if (!Auth::validateCsrf($_POST['csrf'] ?? null)) {
        render('forbidden.php', [], 403);
        exit;
    }
    TagRepository::delete($pdo, (int) $m[1], $user['id']);
    redirect(safeTagsBack($_POST['back'] ?? null));
}

if ($method === 'GET' && $path === '/tags/merge') {
    $user = requireUser();
    render('tags_merge.php', [
        'tags' => TagRepository::allForUser(Database::pdo(Config::load(dirname(__DIR__))), $user['id']),
        'error' => null,
    ]);
    exit;
}

if ($method === 'POST' && $path === '/tags/merge') {
    $user = requireUser();
    $pdo = Database::pdo(Config::load(dirname(__DIR__)));
    $from = (int) ($_POST['from_id'] ?? 0);
    $to = (int) ($_POST['to_id'] ?? 0);
    $showForm = static function (?string $error, int $status = 200) use ($pdo, $user): void {
        render('tags_merge.php', [
            'tags' => TagRepository::allForUser($pdo, $user['id']),
            'error' => $error,
        ], $status);
        exit;
    };
    if (!Auth::validateCsrf($_POST['csrf'] ?? null)) {
        $showForm('Invalid form. Please try again.', 403);
    }
    if ($from === $to || TagRepository::findById($pdo, $from, $user['id']) === null || TagRepository::findById($pdo, $to, $user['id']) === null) {
        $showForm('Choose two different, existing tags.', 400);
    }
    TagRepository::merge($pdo, $from, $to, $user['id']);
    redirect('/tags');
}

if (str_starts_with($path, '/api/')) {
    jsonError(404, 'not_found', 'Not found');
}
render('not_found.php', [], 404);
