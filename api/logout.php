<?php
// api/logout.php
// POST-only and CSRF-protected (auth.php enforces the token on every POST), so
// another website can't log a user out by embedding <img src="api/logout.php">.
require_once __DIR__ . '/../includes/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    // A plain link / address-bar visit must not log anyone out.
    header('Location: ../Home_Feed.php');
    exit;
}

rememberForget();
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();

// fetch() callers (cfLogout in js/csrf.js) send the token as a header and want JSON;
// a classic <form> post just gets redirected to the login page.
if (!empty($_SERVER['HTTP_X_CSRF_TOKEN'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
    exit;
}

header('Location: ../Login.php');
exit;
