<?php
// api/feedback_submit.php — saves the feedback form (reports.html). Works logged in or logged out.
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

function out($ok, $msg, $code = 200) {
    http_response_code($code);
    echo json_encode(['success' => $ok, 'message' => $msg]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'Method not allowed.', 405);

$name    = trim($_POST['name'] ?? '');
$email   = strtolower(trim($_POST['email'] ?? ''));
$message = trim($_POST['message'] ?? '');

if ($name === '' || mb_strlen($name) > 120)                 out(false, 'Please enter your name (max 120 characters).');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) out(false, 'Please enter a valid email address.');
if (mb_strlen($message) < 5)                                out(false, 'Please write a little more in your comments.');
if (mb_strlen($message) > 2000)                             out(false, 'Comments are too long (max 2000 characters).');

// Basic spam guard: at most 3 submissions per email in 10 minutes
$chk = $pdo->prepare('SELECT COUNT(*) AS c FROM feedback WHERE email = ? AND created_at > (NOW() - INTERVAL 10 MINUTE)');
$chk->execute([$email]);
if ((int) $chk->fetch()['c'] >= 3) out(false, 'You have sent several messages recently. Please try again in a few minutes.', 429);

$userId = isLoggedIn() ? (int) $_SESSION['user_id'] : null;

$stmt = $pdo->prepare('INSERT INTO feedback (user_id, name, email, message) VALUES (?, ?, ?, ?)');
$stmt->execute([$userId, $name, $email, $message]);

out(true, 'Thank you! Your feedback has been sent.');
