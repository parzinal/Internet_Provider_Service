CREATE TABLE IF NOT EXISTS login_rate_limits (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    scope_key_hash CHAR(64) NOT NULL UNIQUE,
    scope_type ENUM('ip', 'ip_email') NOT NULL,
    scope_value VARCHAR(190) NOT NULL,
    attempts INT UNSIGNED NOT NULL DEFAULT 0,
    window_started_at DATETIME NOT NULL,
    blocked_until DATETIME NULL,
    exceed_count INT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    INDEX idx_login_rate_limits_scope_type (scope_type),
    INDEX idx_login_rate_limits_blocked_until (blocked_until),
    INDEX idx_login_rate_limits_updated_at (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
