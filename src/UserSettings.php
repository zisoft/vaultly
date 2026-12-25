<?php

declare(strict_types=1);

namespace Vaultly;

use PDO;

final class UserSettings
{
    /** @return array{sort:string, is_read:int|null, shared:string, fetch_favicons:bool} */
    public static function get(PDO $pdo, int $userId): array
    {
        $stmt = $pdo->prepare('SELECT sort, is_read, shared, fetch_favicons FROM user_settings WHERE user_id = :uid');
        $stmt->execute(['uid' => $userId]);
        $row = $stmt->fetch();
        return $row === false
            ? ['sort' => 'newest', 'is_read' => null, 'shared' => 'all', 'fetch_favicons' => true]
            : ['sort' => $row['sort'], 'is_read' => $row['is_read'] === null ? null : (int) $row['is_read'], 'shared' => $row['shared'], 'fetch_favicons' => (bool) $row['fetch_favicons']];
    }

    public static function setFetchFavicons(PDO $pdo, int $userId, bool $enabled): void
    {
        $pdo->prepare(
            'INSERT INTO user_settings (user_id, fetch_favicons) VALUES (:uid, :flag)
             ON DUPLICATE KEY UPDATE fetch_favicons = VALUES(fetch_favicons)'
        )->execute(['uid' => $userId, 'flag' => $enabled ? 1 : 0]);
    }

    /** @param array{sort:string, is_read:int|null, shared:string} $prefs */
    public static function save(PDO $pdo, int $userId, array $prefs): void
    {
        $pdo->prepare(
            'INSERT INTO user_settings (user_id, sort, is_read, shared) VALUES (:uid, :sort, :is_read, :shared)
             ON DUPLICATE KEY UPDATE sort = VALUES(sort), is_read = VALUES(is_read), shared = VALUES(shared)'
        )->execute([
            'uid' => $userId, 'sort' => $prefs['sort'],
            'is_read' => $prefs['is_read'], 'shared' => $prefs['shared'],
        ]);
    }
}
