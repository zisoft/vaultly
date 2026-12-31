<?php

declare(strict_types=1);

namespace Vaultly;

use PDO;

final class UserSettings
{
    /** @return array{sort:string, is_read:int|null, shared:string, favicon_mode:string} */
    public static function get(PDO $pdo, int $userId): array
    {
        $stmt = $pdo->prepare('SELECT sort, is_read, shared, favicon_mode FROM user_settings WHERE user_id = :uid');
        $stmt->execute(['uid' => $userId]);
        $row = $stmt->fetch();
        return $row === false
            ? ['sort' => 'newest', 'is_read' => null, 'shared' => 'all', 'favicon_mode' => 'local']
            : ['sort' => $row['sort'], 'is_read' => $row['is_read'] === null ? null : (int) $row['is_read'], 'shared' => $row['shared'], 'favicon_mode' => in_array($row['favicon_mode'], ['local', 'fallback', 'none'], true) ? $row['favicon_mode'] : 'local'];
    }

    /** @return array{favicon_mode:string, theme:string, date_format:string, description_layout:string, show_url:bool, show_notes:bool, actions:string[], open_in:string, per_page:int, sticky_pagination:bool, hide_bundles:bool, tag_search:string} */
    public static function getDisplay(PDO $pdo, int $userId): array
    {
        $stmt = $pdo->prepare(
            'SELECT favicon_mode, theme, date_format, description_layout, show_url, show_notes, actions, open_in,
                    per_page, sticky_pagination, hide_bundles, tag_search, collapse_side_panel, tag_grouping, auto_tagging,
                    enable_sharing, enable_public_sharing, unread_by_default, shared_by_default
             FROM user_settings WHERE user_id = :uid'
        );
        $stmt->execute(['uid' => $userId]);
        $row = $stmt->fetch();
        if ($row === false) {
            return [
                'favicon_mode' => 'local', 'theme' => 'auto', 'date_format' => 'absolute',
                'description_layout' => 'inline', 'show_url' => false, 'show_notes' => false,
                'actions' => ['view', 'edit', 'archive', 'remove'], 'open_in' => 'new',
                'per_page' => 25, 'sticky_pagination' => false, 'hide_bundles' => false, 'tag_search' => 'strict', 'collapse_side_panel' => false, 'tag_grouping' => 'disabled', 'auto_tagging' => '',
            'enable_sharing' => true, 'enable_public_sharing' => true, 'unread_by_default' => true, 'shared_by_default' => false,
            ];
        }
        return [
            'favicon_mode' => in_array($row['favicon_mode'], ['local', 'fallback', 'none'], true) ? $row['favicon_mode'] : 'local',
            'theme' => in_array($row['theme'], ['auto', 'light', 'dark'], true) ? $row['theme'] : 'auto',
            'date_format' => in_array($row['date_format'], ['absolute', 'relative', 'hidden'], true) ? $row['date_format'] : 'absolute',
            'description_layout' => in_array($row['description_layout'], ['inline', 'separate'], true) ? $row['description_layout'] : 'inline',
            'show_url' => (bool) $row['show_url'],
            'show_notes' => (bool) $row['show_notes'],
            'actions' => array_values(array_intersect(['view', 'edit', 'archive', 'remove'], explode(',', $row['actions']))),
            'open_in' => in_array($row['open_in'], ['new', 'same'], true) ? $row['open_in'] : 'new',
            'per_page' => max(5, min(100, (int) $row['per_page'])),
            'sticky_pagination' => (bool) $row['sticky_pagination'],
            'hide_bundles' => (bool) $row['hide_bundles'],
            'tag_search' => in_array($row['tag_search'], ['strict', 'lax'], true) ? $row['tag_search'] : 'strict',
            'collapse_side_panel' => (bool) $row['collapse_side_panel'],
            'tag_grouping' => in_array($row['tag_grouping'], ['disabled', 'alphabetical'], true) ? $row['tag_grouping'] : 'disabled',
            'auto_tagging' => (string) ($row['auto_tagging'] ?? ''),
            'enable_sharing' => (bool) $row['enable_sharing'],
            'enable_public_sharing' => (bool) $row['enable_public_sharing'],
            'unread_by_default' => (bool) $row['unread_by_default'],
            'shared_by_default' => (bool) $row['shared_by_default'],
        ];
    }

    /** @param array{favicon_mode:string, theme:string, date_format:string, description_layout:string, show_url:bool, show_notes:bool, actions:string[], open_in:string, per_page:int, sticky_pagination:bool, hide_bundles:bool, tag_search:string} $prefs */
    public static function saveDisplay(PDO $pdo, int $userId, array $prefs): void
    {
        $pdo->prepare(
            'INSERT INTO user_settings
                (user_id, favicon_mode, theme, date_format, description_layout, show_url, show_notes, actions, open_in,
                 per_page, sticky_pagination, hide_bundles, tag_search, collapse_side_panel, tag_grouping, auto_tagging,
                 enable_sharing, enable_public_sharing, unread_by_default, shared_by_default)
             VALUES (:uid, :fav, :theme, :date, :layout, :url, :notes, :actions, :open, :per, :sticky, :hide, :tagsearch, :collapse, :grouping, :autotag, :enableshare, :enablepub, :unreaddef, :shareddef)
             ON DUPLICATE KEY UPDATE favicon_mode = VALUES(favicon_mode), theme = VALUES(theme),
                date_format = VALUES(date_format), description_layout = VALUES(description_layout),
                show_url = VALUES(show_url), show_notes = VALUES(show_notes), actions = VALUES(actions), open_in = VALUES(open_in),
                per_page = VALUES(per_page), sticky_pagination = VALUES(sticky_pagination),
                hide_bundles = VALUES(hide_bundles), tag_search = VALUES(tag_search),
                collapse_side_panel = VALUES(collapse_side_panel), tag_grouping = VALUES(tag_grouping),
                auto_tagging = VALUES(auto_tagging),
                enable_sharing = VALUES(enable_sharing), enable_public_sharing = VALUES(enable_public_sharing),
                unread_by_default = VALUES(unread_by_default), shared_by_default = VALUES(shared_by_default)'
        )->execute([
            'uid' => $userId, 'fav' => in_array($prefs['favicon_mode'], ['local', 'fallback', 'none'], true) ? $prefs['favicon_mode'] : 'local', 'theme' => $prefs['theme'],
            'date' => $prefs['date_format'], 'layout' => $prefs['description_layout'],
            'url' => $prefs['show_url'] ? 1 : 0, 'notes' => $prefs['show_notes'] ? 1 : 0,
            'actions' => implode(',', $prefs['actions']), 'open' => $prefs['open_in'],
            'per' => max(5, min(100, $prefs['per_page'])),
            'sticky' => $prefs['sticky_pagination'] ? 1 : 0, 'hide' => $prefs['hide_bundles'] ? 1 : 0,
            'tagsearch' => $prefs['tag_search'],
            'collapse' => $prefs['collapse_side_panel'] ? 1 : 0,
            'grouping' => $prefs['tag_grouping'],
            'autotag' => mb_substr((string) ($prefs['auto_tagging'] ?? ''), 0, 5000),
            'enableshare' => $prefs['enable_sharing'] ? 1 : 0, 'enablepub' => $prefs['enable_public_sharing'] ? 1 : 0,
            'unreaddef' => $prefs['unread_by_default'] ? 1 : 0, 'shareddef' => $prefs['shared_by_default'] ? 1 : 0,
        ]);
    }

    /** @param array{sort:string, is_read:int|null, shared:string} $prefs */
    public static function save(PDO $pdo, int $userId, array $prefs): void
    {
        // is_read is only written when the caller passes it, so saving
        // sort/shared defaults does not erase a stored read/unread default.
        if (array_key_exists('is_read', $prefs)) {
            $pdo->prepare(
                'INSERT INTO user_settings (user_id, sort, is_read, shared) VALUES (:uid, :sort, :is_read, :shared)
                 ON DUPLICATE KEY UPDATE sort = VALUES(sort), is_read = VALUES(is_read), shared = VALUES(shared)'
            )->execute([
                'uid' => $userId, 'sort' => $prefs['sort'],
                'is_read' => $prefs['is_read'], 'shared' => $prefs['shared'],
            ]);
            return;
        }
        $pdo->prepare(
            'INSERT INTO user_settings (user_id, sort, shared) VALUES (:uid, :sort, :shared)
             ON DUPLICATE KEY UPDATE sort = VALUES(sort), shared = VALUES(shared)'
        )->execute(['uid' => $userId, 'sort' => $prefs['sort'], 'shared' => $prefs['shared']]);
    }
}
