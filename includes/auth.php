<?php
// includes/auth.php — session bootstrap, login guard, output-escape helper

if (session_status() === PHP_SESSION_NONE) {
    $secure = !empty($_SERVER['HTTPS']);
    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    } else {
        // Older PHP: SameSite is passed through the path value
        session_set_cookie_params(0, '/; samesite=Lax', '', $secure, true);
    }
    session_start();
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/remember.php';

// Must run before the CSRF check and any login check
rememberRestore();

// Applies to every POST/PUT/DELETE that loads this file
csrfEnforce();

/** Escape a string for safe HTML output */
function h($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

/** True if a user is currently logged in */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Short fingerprint of the user's current password hash. It is stored in the session at
 * login; when the password changes (reset link or Change Password) the hash changes, so
 * every other session that still holds the old fingerprint is logged out.
 */
function passwordFingerprint($passwordHash) {
    return substr(hash('sha256', (string) $passwordHash), 0, 32);
}

/** Call at the top of any page/API that requires login. Redirects HTML pages, JSON-errors APIs. */
function requireLogin($isApi = false) {
    global $pdo;

    if (isLoggedIn()) {
        // Kick out accounts that were banned (or deleted) while their session was still active,
        // and sessions that were opened before the password was changed.
        $stmt = $pdo->prepare('SELECT is_banned, password FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $row = $stmt->fetch();
        $fp  = $row ? passwordFingerprint($row['password']) : '';
        if (!$row || (int)$row['is_banned'] === 1) {
            $_SESSION = [];
            session_destroy();
        } elseif (!isset($_SESSION['pw_fp'])) {
            // Session from before this check existed: adopt the current fingerprint
            $_SESSION['pw_fp'] = $fp;
        } elseif (!hash_equals($_SESSION['pw_fp'], $fp)) {
            $_SESSION = [];
            session_destroy();
        }
    }

    if (!isLoggedIn()) {
        if ($isApi) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Not logged in.']);
        } else {
            header('Location: Login.php');
        }
        exit;
    }
}

/** Fetch the current logged-in user's row, or null */
function currentUser() {
    global $pdo;
    if (!isLoggedIn()) return null;
    $stmt = $pdo->prepare('SELECT id, full_name, age, gender, phone, dob, email, student_id, department, semester, batch, photo, bio, role, created_at FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

/** Admin-only guard (used by the admin panel later) */
function requireAdmin($isApi = false) {
    requireLogin($isApi);
    $u = currentUser();
    if (!$u || $u['role'] !== 'admin') {
        http_response_code(403);
        if ($isApi) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Forbidden.']);
        } else {
            echo 'Forbidden.';
        }
        exit;
    }
}
