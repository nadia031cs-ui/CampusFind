-- Run once on an existing database, BEFORE uploading the new PHP files
CREATE TABLE IF NOT EXISTS remember_tokens (
    selector   CHAR(24) NOT NULL PRIMARY KEY,
    token_hash CHAR(64) NOT NULL,
    user_id    INT NOT NULL,
    pw_fp      CHAR(32) NOT NULL,
    expires_at DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
