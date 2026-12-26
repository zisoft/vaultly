<?php

declare(strict_types=1);

namespace Vaultly;

use PDO;

final class TokenRepository
{
    /** @return string plaintext token (shown once; only the SHA-256 hash is stored) */
    public static function create(PDO $pdo, int $userId, ?string $name, int $days): string
    {
        $token = 'vl_' . bin2hex(random_bytes(32)); // 256 bits of entropy
        $pdo->prepare(
            'INSERT INTO api_tokens (user_id, name, token_hash, expires_at) VALUES (:uid, :name, :hash, :expires)'
        )->execute([
            'uid' => $userId,
            'name' => $name,
            'hash' => hash('sha256', $token),
            'expires' => gmdate('Y-m-d H:i:s', time() + $days * 86400),
        ]);
        return $token;
    }

    /** @return array{id:int, username:string, role:string}|null */
    public static function authenticate(PDO $pdo, string $token): ?array
    {
        $stmt = $pdo->prepare(
            'SELECT t.user_id, u.username, u.role FROM api_tokens t
             JOIN users u ON u.id = t.user_id
             WHERE t.token_hash = :hash AND t.revoked_at IS NULL
               AND t.expires_at > UTC_TIMESTAMP() AND u.is_active = 1'
        );
        $stmt->execute(['hash' => hash('sha256', $token)]);
        $row = $stmt->fetch();
        return $row === false ? null : [
            'id' => (int) $row['user_id'],
            'username' => $row['username'],
            'role' => $row['role'],
        ];
    }

    /** @return array<int, array{id:int, name:?string, created_at:string, expires_at:string, revoked_at:?string}> */
    public static function listForUser(PDO $pdo, int $userId): array
    {
        $stmt = $pdo->prepare(
            'SELECT id, name, created_at, expires_at, revoked_at FROM api_tokens
             WHERE user_id = :uid ORDER BY id DESC'
        );
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }

    public static function revokeAllForUser(PDO $pdo, int $userId): void
    {
        $pdo->prepare('DELETE FROM api_tokens WHERE user_id = :uid')->execute(['uid' => $userId]);
    }

    public static function revoke(PDO $pdo, int $id, int $userId): void
    {
        $pdo->prepare('DELETE FROM api_tokens WHERE id = :id AND user_id = :uid')
            ->execute(['id' => $id, 'uid' => $userId]);
    }
}
