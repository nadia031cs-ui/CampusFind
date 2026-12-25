<?php
// api/reset_password.php — public endpoint. Takes token + new password, updates the password.
require_once __DIR__ . '/../includes/auth.php';   // session + CSRF check
require_once __DIR__ . '/../includes/password_reset.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');

function respond($success, $message) {
    echo json_encode(['success' => $success, 'message' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    respond(false, 'Method not allowed.');
}

$token    = trim($_POST['token'] ?? '');
$password = $_POST['newPassword'] ?? '';
$confirm  = $_POST['confirmPassword'] ?? '';

if ($password === '' || $confirm === '') {
    respond(false, 'Please fill in both password fields.');
}
if (strlen($password) < 6) {
    respond(false, 'Password must be at least 6 characters.');
}
if ($password !== $confirm) {
    respond(false, 'Passwords do not match.');
}

try {
    ensurePasswordResetsTable($pdo);

    $reset = findValidReset($pdo, $token);
    if (!$reset) {
        respond(false, 'This reset link is invalid or has expired. Please request a new one.');
    }

    $pdo->beginTransaction();

    $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')
        ->execute([password_hash($password, PASSWORD_DEFAULT), $reset['user_id']]);

    // Burn this link and any other open ones for the account
    $pdo->prepare('UPDATE cf_password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL')
        ->execute([$reset['user_id']]);

    // Lift any login lockout so the user can sign in right away
    $pdo->prepare('DELETE FROM login_attempts WHERE email = ?')->execute([strtolower($reset['email'])]);

    $pdo->commit();

    // Sessions that were logged in with the old password are closed automatically
    // (requireLogin() compares the password fingerprint), including this browser's.
    if (isLoggedIn()) {
        $_SESSION = [];
        session_destroy();
    }

    respond(true, 'Password updated successfully.');

} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('reset_password.php error: ' . $e->getMessage());
    respond(false, 'Something went wrong while resetting your password.');
}
