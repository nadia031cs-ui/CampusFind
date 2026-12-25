-- Optional: the app creates this table automatically on first use.
-- Run it manually in phpMyAdmin only if you prefer.
CREATE TABLE IF NOT EXISTS cf_password_resets (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NULL,
    email       VARCHAR(255) NOT NULL,
    token_hash  CHAR(64) NOT NULL,
    ip_address  VARCHAR(45) NOT NULL,
    expires_at  DATETIME NOT NULL,
    used_at     DATETIME NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_token_hash (token_hash),
    KEY idx_email_created (email, created_at),
    KEY idx_ip_created (ip_address, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
