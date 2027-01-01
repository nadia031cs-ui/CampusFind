<?php
// includes/remember.php: "Remember me" with a database token, independent of PHP session lifetime.
// Cookie = selector:validator. Only a hash of the validator is stored.

const REMEMBER_COOKIE = 'cf_remember';
const REMEMBER_DAYS   = 30;

function rememberSetCookie(string $value, int $expires): void {
    $secure = !empty($_SERVER['HTTPS']);
    if (PHP_VERSION_ID >= 70300) {
        setcookie(REMEMBER_COOKIE, $value, [
            'expires' => $expires, 'path' => '/', 'secure' => $secure,
            'httponly' => true, 'samesite' => 'Lax',
        ]);
    } else {
        setcookie(REMEMBER_COOKIE, $value, $expires, '/; samesite=Lax', '', $secure, true);
    }
}

/** Splits the cookie into [selector, validator], or null if missing/malformed. */
function rememberParseCookie(): ?array {
    $raw = $_COOKIE[REMEMBER_COOKIE] ?? '';
    if (!is_string($raw) || !preg_match('/^([a-f0-9]{24}):([a-f0-9]{64})$/', $raw, $m)) return null;
    return [$m[1], $m[2]];
}

/** Deletes this browser's token and cookie. */
function rememberForget(): void {
    global $pdo;
    $parts = rememberParseCookie();
    if ($parts) {
        $pdo->prepare('DELETE FROM remember_tokens WHERE selector = ?')->execute([$parts[0]]);
    }
    if (isset($_COOKIE[REMEMBER_COOKIE])) {
        rememberSetCookie('', time() - 42000);
        unset($_COOKIE[REMEMBER_COOKIE]);
    }
}

function rememberIssue(int $userId, string $passwordHash): void {
    global $pdo;
    rememberForget();
    $pdo->exec('DELETE FROM remember_tokens WHERE expires_at < NOW()');

    $selector  = bin2hex(random_bytes(12));
    $validator = bin2hex(random_bytes(32));
    $pdo->prepare(
        'INSERT INTO remember_tokens (selector, token_hash, user_id, pw_fp, expires_at)
         VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ' . REMEMBER_DAYS . ' DAY))'
    )->execute([$selector, hash('sha256', $validator), $userId, passwordFingerprint($passwordHash)]);

    rememberSetCookie($selector . ':' . $validator, time() + 86400 * REMEMBER_DAYS);
}

/** Logs the user back in when the PHP session is gone but the cookie is still valid. */
function rememberRestore(): void {
    global $pdo;
    if (isset($_SESSION['user_id'])) return;
    $parts = rememberParseCookie();
    if (!$parts) return;

    $stmt = $pdo->prepare(
        'SELECT t.token_hash, t.pw_fp, u.id, u.full_name, u.password, u.is_banned
           FROM remember_tokens t JOIN users u ON u.id = t.user_id
          WHERE t.selector = ? AND t.expires_at > NOW()'
    );
    $stmt->execute([$parts[0]]);
    $row = $stmt->fetch();

    // Rejected if: unknown/expired, wrong validator, banned, or password changed since
    if (!$row
        || !hash_equals($row['token_hash'], hash('sha256', $parts[1]))
        || (int) $row['is_banned'] === 1
        || !hash_equals($row['pw_fp'], passwordFingerprint($row['password']))) {
        rememberForget();
        return;
    }

    session_regenerate_id(true);
    $_SESSION['user_id']  = $row['id'];
    $_SESSION['username'] = $row['full_name'];
    $_SESSION['pw_fp']    = $row['pw_fp'];
}
