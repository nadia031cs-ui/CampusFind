<?php
// includes/csrf.php — CSRF token generation + enforcement

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfTokenFromRequest(): string {
    // Header (fetch/XHR) first, then form/FormData field
    return $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
}

/** Rejects any state-changing request without a valid token. */
function csrfEnforce(): void {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) return;

    $sent = csrfTokenFromRequest();
    if (empty($_SESSION['csrf_token']) || $sent === '' || !hash_equals($_SESSION['csrf_token'], $sent)) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Security check failed. Please refresh the page and try again.']);
        exit;
    }
}
