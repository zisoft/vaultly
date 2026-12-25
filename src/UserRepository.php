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
