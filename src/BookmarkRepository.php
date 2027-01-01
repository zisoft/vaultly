<?php

declare(strict_types=1);

namespace Vaultly;

use PDO;

final class BookmarkRepository
{
    /**
     * Validate raw form input. Returns [normalized data, error|null].
     * Data keys: url, title, description, notes, is_read, tags (string[]).
     */
    public static function validate(array $input): array
    {
        $url = trim((string) ($input['url'] ?? ''));
        $title = trim((string) ($input['title'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $notes = trim((string) ($input['notes'] ?? ''));
        $isRead = in_array($input['is_read'] ?? null, [true, 1, '1'], true);
        $tagList = is_array($input['tags'] ?? null) ? $input['tags'] : explode(',', (string) ($input['tags'] ?? ''));
        $tags = [];
        $seen = [];
        foreach ($tagList as $raw) {
            if (!is_string($raw) && !is_int($raw)) {
                return [[], 'Tags must be strings.'];
            }
            $name = trim((string) $raw);
            if ($name === '' || isset($seen[strtolower($name)])) {
                continue;
            }
            // '|' is the GROUP_CONCAT separator in listFor(); reject it so tags round-trip.
            if (strlen($name) > 100 || preg_match('/[\x00-\x1F|]/', $name)) {
                return [[], 'Tags must be at most 100 characters, contain no control characters, and no "|".'];
            }
            $seen[strtolower($name)] = true;
            $tags[] = $name;
        }

        if ($url === '' || strlen($url) > 2048 || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return [[], 'URL must be a valid URL (max 2048 characters).'];
        }
        if (strlen($title) > 255) {
            return [[], 'Title must be at most 255 characters.'];
        }
        if (strlen($description) > 65535 || strlen($notes) > 65535) {
            return [[], 'Description and notes must be at most 65535 characters.'];
        }
        if (count($tags) > 20) {
            return [[], 'At most 20 tags per bookmark.'];
        }
        return [[
            'url' => $url,
            'title' => $title,
            'description' => $description === '' ? null : $description,
            'notes' => $notes === '' ? null : $notes,
            'is_read' => $isRead,
            'tags' => $tags,
        ], null];
    }

    public static function findByUrl(PDO $pdo, int $userId, string $url): ?array
    {
        $stmt = $pdo->prepare('SELECT id FROM bookmarks WHERE user_id = :uid AND url = :url');
        $stmt->execute(['uid' => $userId, 'url' => $url]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** @return array<string,mixed>|null bookmark row + 'tags' (string[]) */
    public static function findById(PDO $pdo, int $id, int $userId): ?array
    {
        $stmt = $pdo->prepare('SELECT * FROM bookmarks WHERE id = :id AND user_id = :uid');
        $stmt->execute(['id' => $id, 'uid' => $userId]);
        $row = $stmt->fetch();
        if ($row === false) {
            return null; // not found or not yours — indistinguishable on purpose
        }
        $row['tags'] = self::tagsFor($pdo, $id);
        return $row;
    }

    /** @param array<string,mixed> $data validated data; $createdAtEpoch preserves an import date (UTC) */
    public static function create(PDO $pdo, int $userId, array $data, ?int $createdAtEpoch = null, array $autoTagRules = []): int
    {
        if ($autoTagRules !== []) {
            $data['tags'] = AutoTagging::apply($autoTagRules, $data['url'], $data['tags']);
        }
        $pdo->beginTransaction();
        try {
            $sql = 'INSERT INTO bookmarks (user_id, url, title, description, notes, is_read'
                . ($createdAtEpoch !== null ? ', created_at' : '')
                . ') VALUES (:uid, :url, :title, :description, :notes, :is_read'
                . ($createdAtEpoch !== null ? ', :created_at' : '') . ')';
            $params = [
                'uid' => $userId, 'url' => $data['url'], 'title' => $data['title'],
                'description' => $data['description'], 'notes' => $data['notes'],
                'is_read' => $data['is_read'] ? 1 : 0,
            ];
            if ($createdAtEpoch !== null) {
                $params['created_at'] = gmdate('Y-m-d H:i:s', $createdAtEpoch);
            }
            $pdo->prepare($sql)->execute($params);
            $id = (int) $pdo->lastInsertId();
            self::syncTags($pdo, $userId, $id, $data['tags']);
            $pdo->commit();
            return $id;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** @param array<string,mixed> $data validated data */
    public static function update(PDO $pdo, int $id, int $userId, array $data): void
    {
        $pdo->beginTransaction();
        try {
            $pdo->prepare(
                'UPDATE bookmarks SET url = :url, title = :title, description = :description,
                 notes = :notes, is_read = :is_read
                 WHERE id = :id AND user_id = :uid'
            )->execute([
                'id' => $id, 'uid' => $userId, 'url' => $data['url'], 'title' => $data['title'],
                'description' => $data['description'], 'notes' => $data['notes'],
                'is_read' => $data['is_read'] ? 1 : 0,
            ]);
            self::syncTags($pdo, $userId, $id, $data['tags']);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function setRead(PDO $pdo, int $id, int $userId, bool $read): void
    {
        $pdo->prepare('UPDATE bookmarks SET is_read = :flag WHERE id = :id AND user_id = :uid')
            ->execute(['flag' => $read ? 1 : 0, 'id' => $id, 'uid' => $userId]);
    }

    /** @param string[] $names up to the 20-tag cap in total */
    public static function addTags(PDO $pdo, int $id, int $userId, array $names): void
    {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM bookmark_tags WHERE bookmark_id = :id');
        $stmt->execute(['id' => $id]);
        $count = (int) $stmt->fetchColumn();
        $insertTag = $pdo->prepare('INSERT IGNORE INTO tags (user_id, name) VALUES (:uid, :name)');
        $findTag = $pdo->prepare('SELECT id FROM tags WHERE user_id = :uid AND name = :name');
        $link = $pdo->prepare('INSERT IGNORE INTO bookmark_tags (bookmark_id, tag_id) VALUES (:bid, :tid)');
        foreach ($names as $name) {
            if ($count >= 20) {
                break;
            }
            $insertTag->execute(['uid' => $userId, 'name' => $name]);
            $findTag->execute(['uid' => $userId, 'name' => $name]);
            $tagId = (int) $findTag->fetchColumn();
            if ($tagId > 0 && $link->execute(['bid' => $id, 'tid' => $tagId]) && $link->rowCount() > 0) {
                $count++;
            }
        }
    }

    /** @param string[] $names */
    public static function removeTags(PDO $pdo, int $id, int $userId, array $names): void
    {
        $stmt = $pdo->prepare(
            'DELETE bt FROM bookmark_tags bt JOIN tags t ON t.id = bt.tag_id
             WHERE bt.bookmark_id = :id AND t.user_id = :uid AND t.name = :name'
        );
        foreach ($names as $name) {
            $stmt->execute(['id' => $id, 'uid' => $userId, 'name' => $name]);
        }
    }

    /** Refresh title/description from the website; invalidates the cached favicon. */
    public static function refreshMetadata(PDO $pdo, int $id, int $userId): void
    {
        $bookmark = self::findById($pdo, $id, $userId);
        if ($bookmark === null) {
            return;
        }
        $meta = MetadataFetcher::fetch($bookmark['url']);
        $set = [];
        $params = ['id' => $id, 'uid' => $userId];
        if (($meta['title'] ?? '') !== '') {
            $set[] = 'title = :title';
            $params['title'] = $meta['title'];
        }
        if (($meta['description'] ?? '') !== '') {
            $set[] = 'description = :description';
            $params['description'] = $meta['description'];
        }
        if ($set !== []) {
            $pdo->prepare('UPDATE bookmarks SET ' . implode(', ', $set) . ' WHERE id = :id AND user_id = :uid')->execute($params);
        }
        FaviconCache::invalidate($userId, (string) (parse_url($bookmark['url'], PHP_URL_HOST) ?? ''));
    }

    public static function setArchived(PDO $pdo, int $id, int $userId, bool $archived): void
    {
        $pdo->prepare('UPDATE bookmarks SET is_archived = :flag WHERE id = :id AND user_id = :uid')
            ->execute(['flag' => $archived ? 1 : 0, 'id' => $id, 'uid' => $userId]);
    }

    public static function delete(PDO $pdo, int $id, int $userId): void
    {
        $pdo->prepare('DELETE FROM bookmarks WHERE id = :id AND user_id = :uid')
            ->execute(['id' => $id, 'uid' => $userId]);
    }

    /** @param array{tags?:string[], is_read?:int, q?:string, sort?:string} $filters */
    private static function whereClause(array $filters, array &$params): string
    {
        $sql = 'b.user_id = :uid';
        $params = ['uid' => $filters['_uid'] ?? 0];
        $archived = $filters['archived'] ?? 'active';
        if ($archived === 'archived') {
            $sql .= ' AND b.is_archived = 1';
        } elseif ($archived !== 'all') {
            $sql .= ' AND b.is_archived = 0';
        }
        foreach (($filters['tags'] ?? []) as $i => $tag) {
            $sql .= ' AND EXISTS (SELECT 1 FROM bookmark_tags bt2
                        JOIN tags t2 ON t2.id = bt2.tag_id
                        WHERE bt2.bookmark_id = b.id AND t2.name = :tag' . $i . ')';
            $params['tag' . $i] = $tag;
        }
        if (isset($filters['is_read'])) {
            $sql .= ' AND b.is_read = :is_read';
            $params['is_read'] = $filters['is_read'];
        }
        if (($filters['shared'] ?? 'all') === 'shared') {
            $sql .= ' AND EXISTS (SELECT 1 FROM share_links sl WHERE sl.bookmark_id = b.id AND sl.revoked_at IS NULL)';
        } elseif (($filters['shared'] ?? 'all') === 'not_shared') {
            $sql .= ' AND NOT EXISTS (SELECT 1 FROM share_links sl WHERE sl.bookmark_id = b.id AND sl.revoked_at IS NULL)';
        }
        if (!empty($filters['untagged'])) {
            $sql .= ' AND NOT EXISTS (SELECT 1 FROM bookmark_tags bt3 WHERE bt3.bookmark_id = b.id)';
        }
        if (!empty($filters['q'])) {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['q']) . '%';
            $sql .= " AND (b.title LIKE :q1 ESCAPE '!' OR b.description LIKE :q2 ESCAPE '!'
                   OR b.url LIKE :q3 ESCAPE '!')";
            $params['q1'] = $params['q2'] = $params['q3'] = $like;
        }
        foreach (($filters['terms'] ?? []) as $i => $term) {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term) . '%';
            $sql .= " AND (b.title LIKE :term{$i}a ESCAPE '!' OR b.description LIKE :term{$i}b ESCAPE '!'
                   OR b.url LIKE :term{$i}c ESCAPE '!')";
            $params['term' . $i . 'a'] = $params['term' . $i . 'b'] = $params['term' . $i . 'c'] = $like;
        }
        if (!empty($filters['any_tags'])) {
            $conds = [];
            foreach ($filters['any_tags'] as $i => $tag) {
                $conds[] = 'EXISTS (SELECT 1 FROM bookmark_tags bt2 JOIN tags t2 ON t2.id = bt2.tag_id
                              WHERE bt2.bookmark_id = b.id AND t2.name = :any' . $i . ')';
                $params['any' . $i] = $tag;
            }
            $sql .= ' AND (' . implode(' OR ', $conds) . ')';
        }
        foreach (($filters['exclude_tags'] ?? []) as $i => $tag) {
            $sql .= ' AND NOT EXISTS (SELECT 1 FROM bookmark_tags bt2 JOIN tags t2 ON t2.id = bt2.tag_id
                        WHERE bt2.bookmark_id = b.id AND t2.name = :exc' . $i . ')';
            $params['exc' . $i] = $tag;
        }
        if (!empty($filters['added_since'])) {
            $sql .= ' AND b.created_at > :added_since';
            $params['added_since'] = $filters['added_since'];
        }
        if (!empty($filters['modified_since'])) {
            $sql .= ' AND b.updated_at > :modified_since';
            $params['modified_since'] = $filters['modified_since'];
        }
        return $sql;
    }

    /** @param array{tags?:string[], is_read?:int, q?:string, sort?:string} $filters */
    public static function countFor(PDO $pdo, int $userId, array $filters): int
    {
        $params = [];
        $sql = 'SELECT COUNT(*) FROM bookmarks b WHERE ' . self::whereClause([...$filters, '_uid' => $userId], $params);
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @param array{tags?:string[], is_read?:int, q?:string, sort?:string} $filters
     * @return array<int, array<string,mixed>> rows with 'tags' (string[])
     */
    public static function listFor(PDO $pdo, int $userId, array $filters, ?int $limit = null, ?int $offset = null): array
    {
        // MySQL's default group_concat_max_len (1024) truncates tag lists;
        // MariaDB's is 1 MB, so this only matters on MySQL installs.
        $pdo->exec('SET SESSION group_concat_max_len = 65535');
        $params = [];
        $sql = 'SELECT b.*, GROUP_CONCAT(t.name ORDER BY t.name SEPARATOR \'|\') AS tag_list
                FROM bookmarks b
                LEFT JOIN bookmark_tags bt ON bt.bookmark_id = b.id
                LEFT JOIN tags t ON t.id = bt.tag_id
                WHERE ' . self::whereClause([...$filters, '_uid' => $userId], $params);
        $order = match ($filters['sort'] ?? 'newest') {
            'oldest' => 'b.created_at ASC, b.id ASC',
            'title' => 'b.title ASC, b.id ASC',
            default => 'b.created_at DESC, b.id DESC',
        };
        $sql .= ' GROUP BY b.id ORDER BY ' . $order;
        if ($limit !== null) {
            $sql .= ' LIMIT :limit OFFSET :offset';
        }
        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        if ($limit !== null) {
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset ?? 0, PDO::PARAM_INT);
        }
        $stmt->execute();
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $row['tags'] = $row['tag_list'] === null ? [] : explode('|', $row['tag_list']);
            unset($row['tag_list']);
        }
        return $rows;
    }

    /** @return array<int, array{name:string, count:int}> tags used by this user, with bookmark counts */
    public static function tagsForUser(PDO $pdo, int $userId): array
    {
        $stmt = $pdo->prepare(
            'SELECT t.name, COUNT(*) AS count FROM tags t
             JOIN bookmark_tags bt ON bt.tag_id = t.id
             JOIN bookmarks b ON b.id = bt.bookmark_id
             WHERE b.user_id = :uid_b AND t.user_id = :uid_t GROUP BY t.id, t.name ORDER BY t.name'
        );
        $stmt->execute(['uid_b' => $userId, 'uid_t' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * Tags used by the bookmarks matching $filters (the currently displayed
     * set), with counts, ordered by name. Same shape as tagsForUser().
     * @return array<int, array{name:string, count:int}>
     */
    public static function tagsForFilter(PDO $pdo, int $userId, array $filters): array
    {
        $params = [];
        $sql = 'SELECT t.name, COUNT(*) AS count FROM tags t
                JOIN bookmark_tags bt ON bt.tag_id = t.id
                JOIN bookmarks b ON b.id = bt.bookmark_id
                WHERE ' . self::whereClause([...$filters, '_uid' => $userId], $params)
                . ' GROUP BY t.id, t.name ORDER BY t.name';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** @return string[] */
    private static function tagsFor(PDO $pdo, int $bookmarkId): array
    {
        $stmt = $pdo->prepare(
            'SELECT t.name FROM tags t
             JOIN bookmark_tags bt ON bt.tag_id = t.id
             WHERE bt.bookmark_id = :id ORDER BY t.name'
        );
        $stmt->execute(['id' => $bookmarkId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /** @param string[] $names */
    private static function syncTags(PDO $pdo, int $userId, int $bookmarkId, array $names): void
    {
        $pdo->prepare('DELETE FROM bookmark_tags WHERE bookmark_id = :id')
            ->execute(['id' => $bookmarkId]);
        foreach ($names as $name) {
            $stmt = $pdo->prepare('SELECT id FROM tags WHERE user_id = :uid AND name = :name');
            $stmt->execute(['uid' => $userId, 'name' => $name]);
            $tagId = $stmt->fetchColumn();
            if ($tagId === false) {
                $pdo->prepare('INSERT INTO tags (user_id, name) VALUES (:uid, :name)')->execute(['uid' => $userId, 'name' => $name]);
                $tagId = (int) $pdo->lastInsertId();
            }
            $pdo->prepare('INSERT IGNORE INTO bookmark_tags (bookmark_id, tag_id) VALUES (:bid, :tid)')
                ->execute(['bid' => $bookmarkId, 'tid' => $tagId]);
        }
    }
}
