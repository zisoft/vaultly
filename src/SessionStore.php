<?php

declare(strict_types=1);

namespace Vaultly;

use PDO;
use SessionHandlerInterface;

/**
 * Sessions live in MySQL, not in PHP's host-controlled storage — so the
 * 30-day sliding expiry is enforced here, not by the host's session TTL.
 */
final class SessionStore implements SessionHandlerInterface
{
    public function __construct(private PDO $pdo)
    {
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $stmt = $this->pdo->prepare(
            'SELECT data FROM sessions WHERE id = :id AND expires_at > UTC_TIMESTAMP()'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? '' : (string) $row['data'];
    }

    public function write(string $id, string $data): bool
    {
        $expires = gmdate('Y-m-d H:i:s', time() + 30 * 86400);
        $this->pdo->prepare(
            'INSERT INTO sessions (id, data, expires_at, last_accessed)
             VALUES (:id, :data, :expires_at, UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE data = VALUES(data), expires_at = VALUES(expires_at), last_accessed = VALUES(last_accessed)'
        )->execute(['id' => $id, 'data' => $data, 'expires_at' => $expires]);
        // Opportunistic cleanup so expired rows do not pile up.
        if (random_int(1, 100) === 1) {
            $this->pdo->prepare('DELETE FROM sessions WHERE expires_at <= UTC_TIMESTAMP()')->execute();
        }
        return true;
    }

    public function destroy(string $id): bool
    {
        $this->pdo->prepare('DELETE FROM sessions WHERE id = :id')->execute(['id' => $id]);
        return true;
    }

    public function create_sid(): string
    {
        return bin2hex(random_bytes(16));
    }

    public function validateId(string $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM sessions WHERE id = :id AND expires_at > UTC_TIMESTAMP()');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() !== false;
    }

    public function gc(int $max_lifetime): int|false
    {
        $stmt = $this->pdo->prepare('DELETE FROM sessions WHERE expires_at <= UTC_TIMESTAMP()');
        $stmt->execute();
        return $stmt->rowCount();
    }
}
