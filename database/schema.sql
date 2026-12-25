-- Vaultly schema (single source of truth). MySQL/MariaDB, InnoDB, utf8mb4.
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bookmarks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    url VARCHAR(2048) NOT NULL,
    title VARCHAR(255) NOT NULL DEFAULT '',
    description TEXT NULL,
    notes TEXT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    is_archived TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_url (user_id, url),
    KEY idx_user_created (user_id, created_at),
    CONSTRAINT fk_bookmarks_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tags (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    UNIQUE KEY uq_user_name (user_id, name),
    CONSTRAINT fk_tags_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Migration: sharing toggles & creation defaults.
ALTER TABLE user_settings ADD COLUMN IF NOT EXISTS enable_sharing TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE user_settings ADD COLUMN IF NOT EXISTS enable_public_sharing TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE user_settings ADD COLUMN IF NOT EXISTS unread_by_default TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE user_settings ADD COLUMN IF NOT EXISTS shared_by_default TINYINT(1) NOT NULL DEFAULT 0;

-- Migration: auto tagging rules.
ALTER TABLE user_settings ADD COLUMN IF NOT EXISTS auto_tagging TEXT NULL;

-- Migration: tag grouping preference.
ALTER TABLE user_settings ADD COLUMN IF NOT EXISTS tag_grouping VARCHAR(12) NOT NULL DEFAULT 'disabled';

-- Migration: collapse side panel preference.
ALTER TABLE user_settings ADD COLUMN IF NOT EXISTS collapse_side_panel TINYINT(1) NOT NULL DEFAULT 0;

-- Migration: pagination & tag-search preferences.
ALTER TABLE user_settings ADD COLUMN IF NOT EXISTS per_page INT NOT NULL DEFAULT 25;
ALTER TABLE user_settings ADD COLUMN IF NOT EXISTS sticky_pagination TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE user_settings ADD COLUMN IF NOT EXISTS hide_bundles TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE user_settings ADD COLUMN IF NOT EXISTS tag_search VARCHAR(10) NOT NULL DEFAULT 'strict';

-- Migration: display preferences.
ALTER TABLE user_settings ADD COLUMN IF NOT EXISTS theme VARCHAR(10) NOT NULL DEFAULT 'auto';
ALTER TABLE user_settings ADD COLUMN IF NOT EXISTS date_format VARCHAR(10) NOT NULL DEFAULT 'absolute';
ALTER TABLE user_settings ADD COLUMN IF NOT EXISTS description_layout VARCHAR(10) NOT NULL DEFAULT 'inline';
ALTER TABLE user_settings ADD COLUMN IF NOT EXISTS show_url TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE user_settings ADD COLUMN IF NOT EXISTS show_notes TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE user_settings ADD COLUMN IF NOT EXISTS actions VARCHAR(50) NOT NULL DEFAULT 'view,edit,archive,remove';
ALTER TABLE user_settings ADD COLUMN IF NOT EXISTS open_in VARCHAR(10) NOT NULL DEFAULT 'new';

-- Migration: favicon fetching preference.
ALTER TABLE user_settings ADD COLUMN IF NOT EXISTS fetch_favicons TINYINT(1) NOT NULL DEFAULT 1;

-- Migration: sort order for bundles.
ALTER TABLE bundles ADD COLUMN IF NOT EXISTS sort VARCHAR(20) NOT NULL DEFAULT 'newest';

-- Migration: archive flag for bookmarks.
ALTER TABLE bookmarks ADD COLUMN IF NOT EXISTS is_archived TINYINT(1) NOT NULL DEFAULT 0;

CREATE TABLE IF NOT EXISTS bookmark_tags (
    bookmark_id INT UNSIGNED NOT NULL,
    tag_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (bookmark_id, tag_id),
    KEY idx_tag (tag_id),
    CONSTRAINT fk_bt_bookmark FOREIGN KEY (bookmark_id) REFERENCES bookmarks (id) ON DELETE CASCADE,
    CONSTRAINT fk_bt_tag FOREIGN KEY (tag_id) REFERENCES tags (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ip VARCHAR(45) NOT NULL,
    username VARCHAR(50) NOT NULL,
    success TINYINT(1) NOT NULL DEFAULT 0,
    attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_ip_user_time (ip, username, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS api_tokens (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    name VARCHAR(100) NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at TIMESTAMP NOT NULL,
    revoked_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_user (user_id),
    CONSTRAINT fk_tokens_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS share_links (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    bookmark_id INT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    revoked_at TIMESTAMP NULL,
    KEY idx_bookmark (bookmark_id),
    CONSTRAINT fk_share_bookmark FOREIGN KEY (bookmark_id) REFERENCES bookmarks (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_settings (
    user_id INT UNSIGNED PRIMARY KEY,
    sort VARCHAR(20) NOT NULL DEFAULT 'newest',
    is_read TINYINT(1) NULL,
    shared VARCHAR(20) NOT NULL DEFAULT 'all',
    fetch_favicons TINYINT(1) NOT NULL DEFAULT 1,
    theme VARCHAR(10) NOT NULL DEFAULT 'auto',
    date_format VARCHAR(10) NOT NULL DEFAULT 'absolute',
    description_layout VARCHAR(10) NOT NULL DEFAULT 'inline',
    show_url TINYINT(1) NOT NULL DEFAULT 0,
    show_notes TINYINT(1) NOT NULL DEFAULT 0,
    actions VARCHAR(50) NOT NULL DEFAULT 'view,edit,archive,remove',
    open_in VARCHAR(10) NOT NULL DEFAULT 'new',
    collapse_side_panel TINYINT(1) NOT NULL DEFAULT 0,
    tag_grouping VARCHAR(12) NOT NULL DEFAULT 'disabled',
    auto_tagging TEXT NULL,
    enable_sharing TINYINT(1) NOT NULL DEFAULT 1,
    enable_public_sharing TINYINT(1) NOT NULL DEFAULT 1,
    unread_by_default TINYINT(1) NOT NULL DEFAULT 1,
    shared_by_default TINYINT(1) NOT NULL DEFAULT 0,
    per_page INT NOT NULL DEFAULT 25,
    sticky_pagination TINYINT(1) NOT NULL DEFAULT 0,
    hide_bundles TINYINT(1) NOT NULL DEFAULT 0,
    tag_search VARCHAR(10) NOT NULL DEFAULT 'strict',
    CONSTRAINT fk_settings_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bundles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    search_terms TEXT NULL,
    tags_any TEXT NULL,
    tags_required TEXT NULL,
    tags_excluded TEXT NULL,
    is_read TINYINT(1) NULL,
    shared VARCHAR(20) NOT NULL DEFAULT 'all',
    sort VARCHAR(20) NOT NULL DEFAULT 'newest',
    position INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_user_pos (user_id, position),
    CONSTRAINT fk_bundles_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Idempotent migration for databases created before the `name` column existed.
ALTER TABLE api_tokens ADD COLUMN IF NOT EXISTS name VARCHAR(100) NULL AFTER user_id;
