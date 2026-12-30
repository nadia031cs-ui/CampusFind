-- CampusFind: admin panel + post approval + feedback migration
-- Safe to run more than once. Paste into phpMyAdmin > SQL tab (select your database first).

-- users.role
SET @s = (SELECT IF(COUNT(*) = 0,
  "ALTER TABLE users ADD COLUMN role ENUM('user','admin') NOT NULL DEFAULT 'user'", 'SELECT 1')
  FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'role');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- users.is_banned
SET @s = (SELECT IF(COUNT(*) = 0,
  "ALTER TABLE users ADD COLUMN is_banned TINYINT(1) NOT NULL DEFAULT 0", 'SELECT 1')
  FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'is_banned');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- items.post_type (Lost / Found) + BACKFILL of existing rows.
-- Runs only when the column does not exist yet:
--   1) add the column as NULL
--   2) guess each old post's type from its description (Found words vs Lost words)
--   3) everything still unknown becomes 'Lost'
--   4) make the column NOT NULL DEFAULT 'Lost'
-- If your database ALREADY has post_type (all old rows became 'Lost'), run
-- sql/backfill_post_type.sql once instead.
SET @need_post_type = (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'items' AND COLUMN_NAME = 'post_type');

SET @s = IF(@need_post_type, "ALTER TABLE items ADD COLUMN post_type ENUM('Lost','Found') NULL AFTER user_id", 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @s = IF(@need_post_type,
  "UPDATE items SET post_type = 'Found'
    WHERE post_type IS NULL
      AND LOWER(description) REGEXP 'found|pawa ?(ge|gi)|paisi|peyechi|peyesi|kuriye'
      AND NOT LOWER(description) REGEXP 'lost|harai|hariye|haray|missing|khuje pac|khuja jac'",
  'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @s = IF(@need_post_type, "UPDATE items SET post_type = 'Lost' WHERE post_type IS NULL", 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @s = IF(@need_post_type, "ALTER TABLE items MODIFY COLUMN post_type ENUM('Lost','Found') NOT NULL DEFAULT 'Lost'", 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- items.status
SET @s = (SELECT IF(COUNT(*) = 0,
  "ALTER TABLE items ADD COLUMN status ENUM('approved','removed','pending') NOT NULL DEFAULT 'approved'", 'SELECT 1')
  FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'items' AND COLUMN_NAME = 'status');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- If status already existed with only ('approved','removed'), this adds 'pending'. Existing rows are untouched.
ALTER TABLE items MODIFY COLUMN status ENUM('approved','removed','pending') NOT NULL DEFAULT 'approved';

-- index for the feed / admin queue
SET @s = (SELECT IF(COUNT(*) = 0,
  "ALTER TABLE items ADD INDEX idx_items_status_created (status, created_at)", 'SELECT 1')
  FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'items' AND INDEX_NAME = 'idx_items_status_created');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- login_attempts (used by api/login.php rate limiting)
CREATE TABLE IF NOT EXISTS login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email_time (email, attempted_at),
    INDEX idx_ip_time (ip_address, attempted_at)
) ENGINE=InnoDB;

-- feedback (reports.html form)
CREATE TABLE IF NOT EXISTS feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_feedback_read (is_read, created_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- To make someone an admin (change the email):
-- UPDATE users SET role = 'admin' WHERE email = 'nadia031cs@gmail.com';
