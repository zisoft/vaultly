<?php

declare(strict_types=1);

namespace Vaultly;

use PDO;

final class ShareRepository
{
    /** @return string plaintext token (only the SHA-256 hash is stored) */
    public static function create(PDO $pdo, int $bookmarkId): string
    {
        $token = bin2hex(random_bytes(32)); // 256 bits
        $pdo->prepare('INSERT INTO share_links (bookmark_id, token_hash) VALUES (:bid, :hash)')
            ->execute(['bid' => $bookmarkId, 'hash' => hash('sha256', $token)]);
        return $token;
    }

    /** @return array{id:int, bookmark_id:int}|null */
    public static function findByToken(PDO $pdo, string $token): ?array
    {
        $stmt = $pdo->prepare(
            'SELECT id, bookmark_id FROM share_links
             WHERE token_hash = :hash AND revoked_at IS NULL'
        );
        $stmt->execute(['hash' => hash('sha256', $token)]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** Whether an active share link exists for this bookmark. */
    public static function hasActive(PDO $pdo, int $bookmarkId): bool
    {
        $stmt = $pdo->prepare(
            'SELECT 1 FROM share_links WHERE bookmark_id = :bid AND revoked_at IS NULL LIMIT 1'
        );
        $stmt->execute(['bid' => $bookmarkId]);
        return $stmt->fetch() !== false;
    }

    public static function revoke(PDO $pdo, int $bookmarkId): void
    {
        $pdo->prepare('UPDATE share_links SET revoked_at = UTC_TIMESTAMP() WHERE bookmark_id = :bid')
            ->execute(['bid' => $bookmarkId]);
    }
}
