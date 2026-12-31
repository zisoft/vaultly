<?php

declare(strict_types=1);

namespace Vaultly;

use PDO;

final class Auth
{
    public const MAX_FAILURES = 5;
    public const WINDOW_MINUTES = 15;

    public static function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            return true;
        }
        // X-Forwarded-Proto is client-supplied; only trust it behind a
        // configured proxy (TRUST_PROXY=1 in .env, exported by the router).
        return getenv('TRUST_PROXY') === '1'
            && ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    }

    public const SESSION_SECONDS = 30 * 86400; // 30 days

    public static function start(PDO $pdo): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        // Sessions live in MySQL (see SessionStore), so the host's session
        // storage TTL cannot log users out early.
        session_set_save_handler(new SessionStore($pdo), true);
        session_set_cookie_params([
            'lifetime' => self::SESSION_SECONDS,
            'path' => '/',
            'httponly' => true,
            'secure' => self::isHttps(),
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    /** @return array{id:int, username:string, role:string}|null */
    public static function currentUser(): ?array
    {
        if (empty($_SESSION['user_id'])) {
            return null;
        }
        return [
            'id' => (int) $_SESSION['user_id'],
            'username' => (string) $_SESSION['username'],
            'role' => (string) $_SESSION['role'],
        ];
    }

    /** True when the session has been idle past the 30-day limit. */
    public static function isIdleExpired(int $now): bool
    {
        return $now - (int) ($_SESSION['last_activity'] ?? $now) > self::SESSION_SECONDS;
    }

    /** Refresh the idle clock and slide the cookie expiry forward with it. */
    public static function touchActivity(int $now): void
    {
        if ($now - (int) ($_SESSION['last_activity'] ?? $now) > 300) {
            $_SESSION['last_activity'] = $now;
            setcookie(session_name(), session_id(), [
                'expires' => $now + self::SESSION_SECONDS,
                'path' => '/',
                'secure' => self::isHttps(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    }

    public static function csrfToken(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function validateCsrf(?string $token): bool
    {
        return is_string($token) && !empty($_SESSION['csrf'])
            && hash_equals($_SESSION['csrf'], $token);
    }

    /**
     * @return array{ok:bool, reason?:'invalid'|'rate_limited', user?:array{id:int, username:string, role:string}}
     */
    public static function login(PDO $pdo, string $username, string $password, string $ip): array
    {
        if (self::recentFailures($pdo, $ip, $username) >= self::MAX_FAILURES) {
            return ['ok' => false, 'reason' => 'rate_limited'];
        }

        $user = UserRepository::findByUsername($pdo, $username);
        $valid = $user !== null && $user['is_active'] === 1
            && password_verify($password, $user['password_hash']);

        if (!$valid) {
            self::recordAttempt($pdo, $ip, $username, false);
            usleep(500_000); // slow down guessing
            return ['ok' => false, 'reason' => 'invalid'];
        }

        self::recordAttempt($pdo, $ip, $username, true);
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['sv'] = (int) ($user['session_version'] ?? 0);
        $_SESSION['last_activity'] = time();
        $_SESSION['csrf'] = bin2hex(random_bytes(32)); // rotate on privilege change
        return ['ok' => true, 'user' => [
            'id' => $user['id'],
            'username' => $user['username'],
            'role' => $user['role'],
        ]];
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'] ?? '',
                'secure' => (bool) $params['secure'],
                'httponly' => (bool) $params['httponly'],
                'samesite' => 'Lax',
            ]);
        }
        session_destroy();
    }

    private static function recentFailures(PDO $pdo, string $ip, string $username): int
    {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE ip = :ip AND username = :username AND success = 0
               AND attempted_at >= (NOW() - INTERVAL ' . self::WINDOW_MINUTES . ' MINUTE)'
        );
        $stmt->execute(['ip' => $ip, 'username' => $username]);
        return (int) $stmt->fetchColumn();
    }

    private static function recordAttempt(PDO $pdo, string $ip, string $username, bool $success): void
    {
        $pdo->prepare('INSERT INTO login_attempts (ip, username, success) VALUES (:ip, :username, :success)')
            ->execute(['ip' => $ip, 'username' => $username, 'success' => $success ? 1 : 0]);
        // Opportunistic cleanup: rows older than the rate-limit window are
        // never counted again, so they must not accumulate forever.
        $pdo->prepare('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL ' . self::WINDOW_MINUTES . ' MINUTE)')
            ->execute();
    }
}
