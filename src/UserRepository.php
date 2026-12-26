<?php

declare(strict_types=1);

namespace Vaultly;

use PDO;

final class UserRepository
{
    /** @return array{id:int, username:string, password_hash:string, role:string, is_active:int}|null */
    public static function findByUsername(PDO $pdo, string $username): ?array
    {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = :username');
        $stmt->execute(['username' => $username]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** @return array<int, array{id:int, username:string, role:string, is_active:int, created_at:string}> */
    public static function all(PDO $pdo): array
    {
        return $pdo->query(
            'SELECT id, username, role, is_active, created_at FROM users ORDER BY id'
        )->fetchAll();
    }

    /** @return array{id:int, username:string, role:string, is_active:int, session_version:int}|null */
    public static function findById(PDO $pdo, int $id): ?array
    {
        $stmt = $pdo->prepare(
            'SELECT id, username, password_hash, role, is_active, session_version FROM users WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function setPassword(PDO $pdo, int $id, string $password): void
    {
        // Bump session_version so every other browser session is logged out.
        $pdo->prepare('UPDATE users SET password_hash = :hash, session_version = session_version + 1 WHERE id = :id')
            ->execute(['hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $id]);
    }

    public static function setActive(PDO $pdo, int $id, bool $active): void
    {
        $pdo->prepare('UPDATE users SET is_active = :active WHERE id = :id')
            ->execute(['active' => $active ? 1 : 0, 'id' => $id]);
    }

    public static function countActiveAdmins(PDO $pdo): int
    {
        return (int) $pdo->query(
            "SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1"
        )->fetchColumn();
    }

    /** @return int new user id */
    public static function create(PDO $pdo, string $username, string $password, string $role): int
    {
        $stmt = $pdo->prepare(
            'INSERT INTO users (username, password_hash, role) VALUES (:username, :hash, :role)'
        );
        $stmt->execute([
            'username' => $username,
            'hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $role,
        ]);
        return (int) $pdo->lastInsertId();
    }

    /** Returns an error message, or null if valid. */
    public static function validateCredentials(string $username, string $password): ?string
    {
        if (!preg_match('/^[A-Za-z0-9_.\-]{3,50}$/', $username)) {
            return 'Username must be 3-50 chars (letters, digits, _ . -)';
        }
        if (strlen($password) < 12) {
            return 'Password must be at least 12 characters';
        }
        return null;
    }
}
