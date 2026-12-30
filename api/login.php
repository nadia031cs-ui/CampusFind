<?php
// api/login.php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

const MAX_FAILS_PER_EMAIL = 5;
const MAX_FAILS_PER_IP    = 20;
const LOCK_MINUTES        = 15;
const GENERIC_ERROR       = 'Invalid email or password.';

function fail($msg = GENERIC_ERROR, $code = 200) {
    http_response_code($code);
    echo json_encode(['success' => false, 'message' => $msg]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('Method not allowed.', 405);
}

$email    = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';
$remember = isset($_POST['remember']) && $_POST['remember'] === 'true';
$ip       = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

// Same message for empty/malformed input, so nothing about the rules leaks
if ($email === '' || $password === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fail();
}

// --- Rate limiting (per account and per IP) ---
$q = $pdo->prepare(
    'SELECT
        COALESCE(SUM(email = ?), 0)      AS by_email,
        COALESCE(SUM(ip_address = ?), 0) AS by_ip
     FROM login_attempts
     WHERE attempted_at > (NOW() - INTERVAL ' . LOCK_MINUTES . ' MINUTE)'
);
$q->execute([$email, $ip]);
$counts = $q->fetch();

if ((int)$counts['by_email'] >= MAX_FAILS_PER_EMAIL || (int)$counts['by_ip'] >= MAX_FAILS_PER_IP) {
    fail('Too many failed attempts. Please try again in ' . LOCK_MINUTES . ' minutes.', 429);
}

// --- Credential check ---
$stmt = $pdo->prepare('SELECT id, full_name, password, photo, is_banned FROM users WHERE email = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user) {
    $ok = password_verify($password, $user['password']);
} else {
    // Spend similar time as a real check so response time doesn't reveal whether the email exists
    password_hash($password, PASSWORD_DEFAULT);
    $ok = false;
}

if (!$user || !$ok) {
    $log = $pdo->prepare('INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)');
    $log->execute([$email, $ip]);
    fail();
}

// Banned check only after the correct password, so it can't be used to probe for accounts
if ((int)$user['is_banned'] === 1) {
    fail('This account has been suspended. Please contact an administrator.');
}

// Success: clear this email's failed attempts
$pdo->prepare('DELETE FROM login_attempts WHERE email = ?')->execute([$email]);

// Regenerate session id on login to prevent session fixation
session_regenerate_id(true);
unset($_SESSION['csrf_token']);   // fresh token for the new session
$_SESSION['user_id']  = $user['id'];
$_SESSION['username'] = $user['full_name'];
$_SESSION['pw_fp']    = passwordFingerprint($user['password']);   // see requireLogin()

if ($remember) {
    // 30-day persistent cookie carrying only the session id, not credentials
    $expires = time() + 60 * 60 * 24 * 30;
    $secure  = !empty($_SERVER['HTTPS']);
    if (PHP_VERSION_ID >= 70300) {
        setcookie(session_name(), session_id(), [
            'expires'  => $expires,
            'path'     => '/',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    } else {
        setcookie(session_name(), session_id(), $expires, '/; samesite=Lax', '', $secure, true);
    }
}

echo json_encode([
    'success'  => true,
    'message'  => 'Login Successful!',
    'username' => $user['full_name'],
    'photo'    => $user['photo'],
    'csrf'     => csrfToken(),
]);
