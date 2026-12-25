<?php
// api/forgot_password.php — public endpoint. Takes an email, and (if an account exists)
// emails a one-time reset link. The answer is identical whether or not the email exists.

// ---- Debug safety net: any PHP fatal/parse error is returned as JSON instead of a blank 500 ----
ini_set('display_errors', '0');
error_reporting(E_ALL);
register_shutdown_function(function () {
    $e = error_get_last();
    if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
        if (!headers_sent()) {
            http_response_code(200);
            header('Content-Type: application/json');
        }
        $debug = !defined('MAIL_DEBUG') || MAIL_DEBUG; // if config itself is broken, show the error
        echo json_encode([
            'success' => false,
            'message' => $debug
                ? 'PHP error: ' . $e['message'] . ' in ' . basename($e['file']) . ' line ' . $e['line']
                : 'Something went wrong. Please try again.',
        ]);
    }
});

require_once __DIR__ . '/../includes/auth.php';   // session + CSRF check
require_once __DIR__ . '/../includes/mailer.php';
require_once __DIR__ . '/../includes/password_reset.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');

const MAX_REQUESTS_PER_EMAIL = 3;    // per hour
const MAX_REQUESTS_PER_IP    = 10;   // per hour

function respond($success, $message, $extra = []) {
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $extra));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    respond(false, 'Method not allowed.');
}

$email = strtolower(trim($_POST['email'] ?? ''));
$ip    = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(false, 'Please enter a valid email address.');
}

$GENERIC = 'If an account exists for that email, a reset link has been sent. Please check your inbox (and spam folder).';

try {
    ensurePasswordResetsTable($pdo);

    // Housekeeping: drop rows older than a day
    $pdo->exec('DELETE FROM cf_password_resets WHERE created_at < (NOW() - INTERVAL 1 DAY)');

    // Rate limit (every request is logged, existing account or not, so limits behave the same for both)
    $q = $pdo->prepare(
        'SELECT COALESCE(SUM(email = ?), 0) AS by_email, COALESCE(SUM(ip_address = ?), 0) AS by_ip
           FROM cf_password_resets WHERE created_at > (NOW() - INTERVAL 1 HOUR)'
    );
    $q->execute([$email, $ip]);
    $c = $q->fetch();
    if ((int)$c['by_email'] >= MAX_REQUESTS_PER_EMAIL || (int)$c['by_ip'] >= MAX_REQUESTS_PER_IP) {
        http_response_code(429);
        respond(false, 'Too many reset requests. Please try again in an hour.');
    }

    $stmt = $pdo->prepare('SELECT id, full_name, is_banned FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    $token = bin2hex(random_bytes(32));

    if (!$user || (int)$user['is_banned'] === 1) {
        // Log a dead row (already "used") so the rate limit counts it; send nothing.
        $pdo->prepare(
            'INSERT INTO cf_password_resets (user_id, email, token_hash, ip_address, expires_at, used_at)
             VALUES (NULL, ?, ?, ?, NOW(), NOW())'
        )->execute([$email, hashResetToken($token), $ip]);
        respond(true, $GENERIC);
    }

    // Cancel any older unused links for this account, then create the new one
    $pdo->prepare('UPDATE cf_password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL')
        ->execute([$user['id']]);

    $pdo->prepare(
        'INSERT INTO cf_password_resets (user_id, email, token_hash, ip_address, expires_at)
         VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ' . (int)RESET_TOKEN_MINUTES . ' MINUTE))'
    )->execute([$user['id'], $email, hashResetToken($token), $ip]);

    $link = rtrim(MAIL_APP_URL, '/') . '/ResetPassword.php?token=' . $token;
    [$ok, $err] = sendPasswordResetEmail($email, (string)$user['full_name'], $link);

    if (!$ok) {
        error_log('forgot_password.php mail error: ' . $err);
        if (MAIL_DEBUG) {
            respond(false, 'Email could not be sent: ' . $err);
        }
    }

    respond(true, $GENERIC);

} catch (Throwable $e) {
    error_log('forgot_password.php error: ' . $e->getMessage());
    respond(false, MAIL_DEBUG ? 'Server error: ' . $e->getMessage() : 'Something went wrong. Please try again.');
}
