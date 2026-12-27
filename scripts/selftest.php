<?php

declare(strict_types=1);

// Assert-based smoke tests for the riskiest logic. Run: php scripts/selftest.php
// Exit code 0 = all passed, 1 = first failure (prints the case).

spl_autoload_register(static function (string $class): void {
    $prefix = 'Vaultly\\';
    if (str_starts_with($class, $prefix)) {
        $file = __DIR__ . '/../src/' . substr($class, strlen($prefix)) . '.php';
        if (is_file($file)) {
            require_once $file;
        }
    }
});

use Vaultly\BookmarkRepository;
use Vaultly\NetscapeExport;
use Vaultly\NetscapeImport;
use Vaultly\SafeHttp;
use Vaultly\TokenRepository;

$checks = 0;
function check(bool $condition, string $case): void
{
    global $checks;
    $checks++;
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$case}\n");
        exit(1);
    }
}

// --- BookmarkRepository::validate ---
[, $err] = BookmarkRepository::validate(['url' => 'not-a-url']);
check($err !== null, 'validate rejects a bad URL');
[$data] = BookmarkRepository::validate(['url' => 'https://example.com', 'tags' => ['a', 'b', 'a']]);
check($data['tags'] === ['a', 'b'], 'validate dedupes tags');
[, $err] = BookmarkRepository::validate(['url' => 'https://example.com', 'tags' => [['nested']]]);
check($err !== null, 'validate rejects non-string tag entries');
[, $err] = BookmarkRepository::validate(['url' => 'https://example.com', 'tags' => ['a|b']]);
check($err !== null, 'validate rejects "|" in tags');

// --- SafeHttp::isPublicHost ---
check(SafeHttp::isPublicHost('127.0.0.1') === false, 'loopback IP rejected');
check(SafeHttp::isPublicHost('169.254.169.254') === false, 'cloud metadata IP rejected');
check(SafeHttp::isPublicHost('10.0.0.5') === false, 'private IP rejected');
check(SafeHttp::isPublicHost('8.8.8.8') === true, 'public IP accepted');
check(SafeHttp::isPublicHost('') === false, 'empty host rejected');

// --- Netscape import/export round trip ---
$html = "<!DOCTYPE NETSCAPE-Bookmark-file-1>\n<DL><p>\n"
    . '    <DT><A HREF="https://example.com/x" ADD_DATE="1700000000" TOREAD="0" TAGS="alpha,beta">Title X</A>' . "\n"
    . "    <DD>Desc X\n</DL><p>\n";
$entries = NetscapeImport::parse($html);
check(count($entries) === 1, 'parse finds one entry');
check($entries[0]['is_read'] === true, 'TOREAD=0 means read');
check($entries[0]['description'] === 'Desc X', 'DD description attached');
$exported = NetscapeExport::render([[
    'url' => 'https://example.com/x', 'title' => 'Title X', 'description' => 'Desc X',
    'created_at' => '2023-11-14 22:13:20', 'is_read' => 1, 'tags' => ['alpha', 'beta'],
]]);
check(str_contains($exported, 'TOREAD="0"'), 'export writes TOREAD for read bookmarks');
check(str_contains($exported, 'TAGS="alpha,beta"'), 'export writes TAGS');
check(count(NetscapeImport::parse($exported)) === 1, 'export re-parses to one entry');

// --- Token hashing: only the hash is stored ---
$pdo = new PDO('sqlite::memory:');
if (method_exists($pdo, 'sqliteCreateFunction')) {
    // PHP < 8.5 path; newer runtimes deprecate this method.
    @$pdo->sqliteCreateFunction('UTC_TIMESTAMP', static fn(): string => gmdate('Y-m-d H:i:s'));
} elseif ($pdo instanceof \Pdo\Sqlite) {
    $pdo->createFunction('UTC_TIMESTAMP', static fn(): string => gmdate('Y-m-d H:i:s'));
}
$pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, username TEXT, password_hash TEXT, role TEXT, is_active INT, session_version INT)');
$pdo->exec("INSERT INTO users (id, username, password_hash, role, is_active, session_version) VALUES (1, 'tester', '', 'admin', 1, 0)");
$pdo->exec('CREATE TABLE api_tokens (id INTEGER PRIMARY KEY, user_id INT, name TEXT, token_hash TEXT, expires_at TEXT, revoked_at TEXT, created_at TEXT)');
$plain = TokenRepository::create($pdo, 1, 'test', 30);
check(str_starts_with($plain, 'vl_') && strlen($plain) > 32, 'token has vl_ prefix and entropy');
check($pdo->query('SELECT token_hash FROM api_tokens')->fetchColumn() !== $plain, 'only the hash is stored');
check(TokenRepository::authenticate($pdo, $plain) !== null, 'token authenticates');

// --- SessionStore: read/destroy/gc (write uses MySQL upsert; covered live) ---
$pdo->exec('CREATE TABLE sessions (id TEXT PRIMARY KEY, data TEXT, expires_at TEXT, last_accessed TEXT)');
$store = new \Vaultly\SessionStore($pdo);
$pdo->exec("INSERT INTO sessions (id, data, expires_at, last_accessed) VALUES ('live1', 'payload', '2999-01-01 00:00:00', '2026-01-01 00:00:00')");
$pdo->exec("INSERT INTO sessions (id, data, expires_at, last_accessed) VALUES ('dead1', 'gone', '2000-01-01 00:00:00', '2026-01-01 00:00:00')");
check($store->read('live1') === 'payload', 'SessionStore reads a live session');
check($store->read('dead1') === '', 'SessionStore hides expired sessions');
check($store->destroy('live1') === true && $store->read('live1') === '', 'SessionStore destroys a session');
$store->gc(0);
check((int) $pdo->query("SELECT COUNT(*) FROM sessions WHERE id = 'dead1'")->fetchColumn() === 0, 'SessionStore gc removes expired rows');

// --- session_version: findById exposes it, setPassword bumps it ---
$row = \Vaultly\UserRepository::findById($pdo, 1);
check(($row['session_version'] ?? null) === 0, 'findById returns session_version');
\Vaultly\UserRepository::setPassword($pdo, 1, 'new-strong-password');
check(\Vaultly\UserRepository::findById($pdo, 1)['session_version'] === 1, 'setPassword bumps session_version');

// --- Auth idle timeout (30 days) ---
$_SESSION = ['last_activity' => 1_000_000];
check(\Vaultly\Auth::isIdleExpired(1_000_000 + 29 * 86400) === false, 'active within 29 days stays logged in');
check(\Vaultly\Auth::isIdleExpired(1_000_000 + 31 * 86400) === true, 'idle 31 days expires');
$_SESSION = [];
check(\Vaultly\Auth::isIdleExpired(1_000_000) === false, 'missing last_activity is treated as fresh');
$_SESSION = ['last_activity' => 1_000_000];
\Vaultly\Auth::touchActivity(1_000_000 + 301); // must not throw (setcookie arity)
check($_SESSION['last_activity'] === 1_000_301, 'touchActivity refreshes last_activity');
unset($_SESSION);

echo "selftest: all {$checks} checks passed\n";
