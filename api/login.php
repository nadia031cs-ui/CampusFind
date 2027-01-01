<?php
// api/login.php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

const MAX_FAILS_PER_EMAIL_IP = 5;    // one account from one IP
const MAX_FAILS_PER_IP       = 20;   // one IP, any account
const MAX_FAILS_PER_EMAIL    = 50;   // backstop against attacks spread over many IPs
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

// --- Rate limiting ---
// Record the attempt FIRST, then count. Parallel requests all see each other's rows,
// so no more than the limit can ever reach the password check.
$pdo->prepare('INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)')->execute([$email, $ip]);
$attemptId = (int) $pdo->lastInsertId();

$q = $pdo->prepare(
    'SELECT
        COALESCE(SUM(email = ? AND ip_address = ?), 0) AS by_pair,
        COALESCE(SUM(ip_address = ?), 0)               AS by_ip,
        COALESCE(SUM(email = ?), 0)                    AS by_email
     FROM login_attempts
     WHERE attempted_at > (NOW() - INTERVAL ' . LOCK_MINUTES . ' MINUTE)
       AND (email = ? OR ip_address = ?)'
);
$q->execute([$email, $ip, $ip, $email, $email, $ip]);
$c = $q->fetch();

if ((int)$c['by_pair'] > MAX_FAILS_PER_EMAIL_IP
    || (int)$c['by_ip'] > MAX_FAILS_PER_IP
    || (int)$c['by_email'] > MAX_FAILS_PER_EMAIL) {
    // A blocked request must not extend the lockout
    $pdo->prepare('DELETE FROM login_attempts WHERE id = ?')->execute([$attemptId]);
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
    fail();   // the attempt is already recorded above
}

// Correct password: clear this account's attempts from this IP only
$pdo->prepare('DELETE FROM login_attempts WHERE email = ? AND ip_address = ?')->execute([$email, $ip]);

// Banned check only after the correct password, so it can't be used to probe for accounts
if ((int)$user['is_banned'] === 1) {
    fail('This account has been suspended. Please contact an administrator.');
}

// Regenerate session id on login to prevent session fixation
session_regenerate_id(true);
unset($_SESSION['csrf_token']);   // fresh token for the new session
$_SESSION['user_id']  = $user['id'];
$_SESSION['username'] = $user['full_name'];
$_SESSION['pw_fp']    = passwordFingerprint($user['password']);   // see requireLogin()

if ($remember) {
    rememberIssue((int) $user['id'], $user['password']);
} else {
    rememberForget();
}

echo json_encode([
    'success'  => true,
    'message'  => 'Login Successful!',
    'username' => $user['full_name'],
    'photo'    => $user['photo'],
    'csrf'     => csrfToken(),
]);
