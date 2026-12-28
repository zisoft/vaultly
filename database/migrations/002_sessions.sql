-- Sessions stored in MySQL so the host's session storage TTL cannot log
-- users out early. Idempotent: safe on fresh installs too.
CREATE TABLE IF NOT EXISTS sessions (
    id VARCHAR(64) PRIMARY KEY,
    data MEDIUMTEXT NOT NULL,
    expires_at DATETIME NOT NULL,
    last_accessed DATETIME NOT NULL,
    KEY idx_expires_at (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
