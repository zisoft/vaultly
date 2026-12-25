<?php

declare(strict_types=1);

namespace Vaultly;

use PDO;

final class BundleRepository
{
    /** @return array<int, array<string,mixed>> */
    public static function listForUser(PDO $pdo, int $userId): array
    {
        $stmt = $pdo->prepare('SELECT * FROM bundles WHERE user_id = :uid ORDER BY position, id');
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }

    /** @return array<string,mixed>|null */
    public static function findById(PDO $pdo, int $id, int $userId): ?array
    {
        $stmt = $pdo->prepare('SELECT * FROM bundles WHERE id = :id AND user_id = :uid');
        $stmt->execute(['id' => $id, 'uid' => $userId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** @param array{name:string, search_terms:string[], tags_any:string[], tags_required:string[], tags_excluded:string[], is_read:int|null, shared:string} $data */
    public static function create(PDO $pdo, int $userId, array $data): int
    {
        $stmt = $pdo->prepare('SELECT COALESCE(MAX(position), -1) + 1 FROM bundles WHERE user_id = :uid');
        $stmt->execute(['uid' => $userId]);
        $position = (int) $stmt->fetchColumn();
        $pdo->prepare(
            'INSERT INTO bundles (user_id, name, search_terms, tags_any, tags_required, tags_excluded, is_read, shared, sort, position)
             VALUES (:uid, :name, :terms, :any, :req, :exc, :is_read, :shared, :sort, :pos)'
        )->execute(self::params($userId, $data, $position));
        return (int) $pdo->lastInsertId();
    }

    /** @param array{name:string, search_terms:string[], tags_any:string[], tags_required:string[], tags_excluded:string[], is_read:int|null, shared:string} $data */
    public static function update(PDO $pdo, int $id, int $userId, array $data): void
    {
        $params = self::params($userId, $data, 0);
        unset($params['pos']); // position is not changed by an edit
        $pdo->prepare(
            'UPDATE bundles SET name = :name, search_terms = :terms, tags_any = :any,
             tags_required = :req, tags_excluded = :exc, is_read = :is_read, shared = :shared, sort = :sort
             WHERE id = :id AND user_id = :uid'
        )->execute([...$params, 'id' => $id]);
    }

    public static function delete(PDO $pdo, int $id, int $userId): void
    {
        $pdo->prepare('DELETE FROM bundles WHERE id = :id AND user_id = :uid')
            ->execute(['id' => $id, 'uid' => $userId]);
    }

    public static function move(PDO $pdo, int $id, int $userId, string $direction): void
    {
        $bundle = self::findById($pdo, $id, $userId);
        if ($bundle === null) {
            return;
        }
        $neighbor = $pdo->prepare(
            $direction === 'up'
                ? 'SELECT * FROM bundles WHERE user_id = :uid AND position < :pos ORDER BY position DESC LIMIT 1'
                : 'SELECT * FROM bundles WHERE user_id = :uid AND position > :pos ORDER BY position ASC LIMIT 1'
        );
        $neighbor->execute(['uid' => $userId, 'pos' => $bundle['position']]);
        $other = $neighbor->fetch();
        if ($other === false) {
            return;
        }
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE bundles SET position = :pos WHERE id = :id')->execute(['pos' => $other['position'], 'id' => $id]);
            $pdo->prepare('UPDATE bundles SET position = :pos WHERE id = :id')->execute(['pos' => $bundle['position'], 'id' => $other['id']]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** Filters for BookmarkRepository::listFor() from a stored bundle row. */
    public static function filtersFrom(array $bundle): array
    {
        $filters = ['sort' => in_array($bundle['sort'] ?? null, ['newest', 'oldest', 'title'], true) ? $bundle['sort'] : 'newest'];
        if (($bundle['search_terms'] ?? '') !== '') {
            $filters['terms'] = self::splitList($bundle['search_terms']);
        }
        if (($bundle['tags_any'] ?? '') !== '') {
            $filters['any_tags'] = self::splitList($bundle['tags_any']);
        }
        if (($bundle['tags_required'] ?? '') !== '') {
            $filters['tags'] = self::splitList($bundle['tags_required']);
        }
        if (($bundle['tags_excluded'] ?? '') !== '') {
            $filters['exclude_tags'] = self::splitList($bundle['tags_excluded']);
        }
        if ($bundle['is_read'] !== null) {
            $filters['is_read'] = (int) $bundle['is_read'];
        }
        $filters['shared'] = $bundle['shared'];
        return $filters;
    }

    /** @return string[] */
    public static function splitList(?string $value): array
    {
        if ($value === null || trim($value) === '') {
            return [];
        }
        return array_values(array_filter(array_map('trim', explode(',', $value))));
    }

    /** @param array<string,mixed> $data */
    private static function params(int $userId, array $data, int $position): array
    {
        return [
            'uid' => $userId, 'name' => $data['name'],
            'terms' => implode(',', $data['search_terms']),
            'any' => implode(',', $data['tags_any']),
            'req' => implode(',', $data['tags_required']),
            'exc' => implode(',', $data['tags_excluded']),
            'is_read' => $data['is_read'], 'shared' => $data['shared'], 'sort' => $data['sort'] ?? 'newest', 'pos' => $position,
        ];
    }
}
