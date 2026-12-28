-- bundles.updated_at: powers the API's date_modified. Guarded so the file
-- is idempotent on MySQL 8 and MariaDB alike.
SET @col_exists := (SELECT COUNT(*) FROM information_schema.COLUMNS
                    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'bundles'
                      AND COLUMN_NAME = 'updated_at');
SET @ddl := IF(@col_exists = 0,
    'ALTER TABLE bundles ADD COLUMN updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
    'SELECT 1');
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
