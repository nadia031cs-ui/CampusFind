<?php
// includes/password_reset.php — table bootstrap + token helpers for the password-reset flow.

/** Creates the cf_password_resets table on first use (safe to call every time). */
function ensurePasswordResetsTable(PDO $pdo): void {
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS cf_password_resets (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
}

function hashResetToken(string $token): string {
    return hash('sha256', $token);
}

/** Returns the matching, unused, unexpired reset row (with the user's email) or false. */
function findValidReset(PDO $pdo, string $token) {
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) return false;
    $stmt = $pdo->prepare(
        'SELECT pr.id, pr.user_id, u.email
           FROM cf_password_resets pr
           JOIN users u ON u.id = pr.user_id
          WHERE pr.token_hash = ? AND pr.used_at IS NULL AND pr.expires_at > NOW()
          LIMIT 1'
    );
    $stmt->execute([hashResetToken($token)]);
    return $stmt->fetch();
}
