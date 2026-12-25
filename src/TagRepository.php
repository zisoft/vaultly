<?php

declare(strict_types=1);

namespace Vaultly;

use PDO;

final class TagRepository
{
    /**
     * @param array{q?:string, unused_only?:bool, sort?:string} $filters
     * @return array<int, array{id:int, name:string, count:int}>
     */
    public static function allForUser(PDO $pdo, int $userId, array $filters = []): array
    {
        $sql = 'SELECT t.id, t.name, COUNT(bt.bookmark_id) AS count
                FROM tags t
                LEFT JOIN bookmark_tags bt ON bt.tag_id = t.id
                LEFT JOIN bookmarks b ON b.id = bt.bookmark_id AND b.user_id = :uid';
        $params = ['uid' => $userId];
        if (!empty($filters['q'])) {
            $sql .= ' AND t.name LIKE :q';
            $params['q'] = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $filters['q']) . '%';
        }
        $sql .= ' GROUP BY t.id, t.name';
        if (!empty($filters['unused_only'])) {
            $sql .= ' HAVING count = 0';
        }
        $sql .= ' ORDER BY ' . match ($filters['sort'] ?? 'name_asc') {
            'name_desc' => 't.name DESC',
            'count_desc' => 'count DESC, t.name ASC',
            'count_asc' => 'count ASC, t.name ASC',
            default => 't.name ASC',
        };
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** @return array{id:int, name:string}|null */
    public static function findById(PDO $pdo, int $id): ?array
    {
        $stmt = $pdo->prepare('SELECT id, name FROM tags WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function findByName(PDO $pdo, string $name): ?array
    {
        $stmt = $pdo->prepare('SELECT id, name FROM tags WHERE name = :name');
        $stmt->execute(['name' => $name]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function create(PDO $pdo, string $name): int
    {
        $pdo->prepare('INSERT INTO tags (name) VALUES (:name)')->execute(['name' => $name]);
        return (int) $pdo->lastInsertId();
    }

    public static function rename(PDO $pdo, int $id, string $name): void
    {
        $pdo->prepare('UPDATE tags SET name = :name WHERE id = :id')
            ->execute(['name' => $name, 'id' => $id]);
    }

    public static function delete(PDO $pdo, int $id): void
    {
        $pdo->prepare('DELETE FROM tags WHERE id = :id')->execute(['id' => $id]);
    }

    /** Move all associations from one tag to another, then delete the source. */
    public static function merge(PDO $pdo, int $fromId, int $toId): void
    {
        $pdo->beginTransaction();
        try {
            $pdo->prepare(
                'INSERT IGNORE INTO bookmark_tags (bookmark_id, tag_id)
                 SELECT bookmark_id, :to FROM bookmark_tags WHERE tag_id = :from'
            )->execute(['to' => $toId, 'from' => $fromId]);
            $pdo->prepare('DELETE FROM bookmark_tags WHERE tag_id = :from')->execute(['from' => $fromId]);
            $pdo->prepare('DELETE FROM tags WHERE id = :id')->execute(['id' => $fromId]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
