-- Replace the fetch_favicons boolean with a favicon_mode enum:
-- 'local' (cache on this server), 'fallback' (local, then DuckDuckGo),
-- 'none' (no icons). Existing users keep their on/off choice.
SET @col_exists := (SELECT COUNT(*) FROM information_schema.COLUMNS
                    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'user_settings'
                      AND COLUMN_NAME = 'favicon_mode');
SET @ddl := IF(@col_exists = 0,
    "ALTER TABLE user_settings ADD COLUMN favicon_mode VARCHAR(20) NOT NULL DEFAULT 'local'",
    'SELECT 1');
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @old_exists := (SELECT COUNT(*) FROM information_schema.COLUMNS
                    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'user_settings'
                      AND COLUMN_NAME = 'fetch_favicons');
SET @ddl := IF(@old_exists > 0,
    "UPDATE user_settings SET favicon_mode = CASE WHEN fetch_favicons = 1 THEN 'local' ELSE 'none' END WHERE favicon_mode = 'local' AND fetch_favicons = 0",
    'SELECT 1');
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @old_exists := (SELECT COUNT(*) FROM information_schema.COLUMNS
                    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'user_settings'
                      AND COLUMN_NAME = 'fetch_favicons');
SET @ddl := IF(@old_exists > 0,
    'ALTER TABLE user_settings DROP COLUMN fetch_favicons',
    'SELECT 1');
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
