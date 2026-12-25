<?php
// api/admin_action.php — admin-only actions (POST + CSRF token enforced by includes/auth.php)
// action: item_approve | item_remove | item_restore | item_delete
//         user_ban | user_unban
//         feedback_read | feedback_unread | feedback_delete
require_once __DIR__ . '/../includes/notifications.php';
header('Content-Type: application/json');

function out($ok, $msg, $code = 200) {
    http_response_code($code);
    echo json_encode(['success' => $ok, 'message' => $msg]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'Method not allowed.', 405);
requireAdmin(true);

$action = $_POST['action'] ?? '';
$id     = (int) ($_POST['id'] ?? 0);
if ($id <= 0) out(false, 'Invalid id.', 400);

// ---------- posts ----------
if (in_array($action, ['item_approve', 'item_remove', 'item_restore', 'item_delete'], true)) {
    $stmt = $pdo->prepare('SELECT id, user_id, status, image_path FROM items WHERE id = ?');
    $stmt->execute([$id]);
    $item = $stmt->fetch();
    if (!$item) out(false, 'Post not found.', 404);

    if ($action === 'item_approve') {
        $pdo->prepare("UPDATE items SET status = 'approved' WHERE id = ?")->execute([$id]);
        createNotification((int) $item['user_id'], 'post', 'Your post has been approved and is now visible in the feed.', 'Home_Feed.php');
        out(true, 'Post approved.');
    }
    if ($action === 'item_remove') {
        $pdo->prepare("UPDATE items SET status = 'removed' WHERE id = ?")->execute([$id]);
        if ($item['status'] === 'pending') {
            createNotification((int) $item['user_id'], 'post', 'Your post was not approved by an admin.', 'Home_Feed.php');
        } else {
            createNotification((int) $item['user_id'], 'post', 'Your post was removed by an admin.', 'Home_Feed.php');
        }
        out(true, 'Post removed.');
    }
    if ($action === 'item_restore') {
        $pdo->prepare("UPDATE items SET status = 'approved' WHERE id = ?")->execute([$id]);
        createNotification((int) $item['user_id'], 'post', 'Your post has been restored and is visible in the feed again.', 'Home_Feed.php');
        out(true, 'Post restored.');
    }
    if ($action === 'item_delete') {
        $pdo->prepare('DELETE FROM items WHERE id = ?')->execute([$id]);
        if ($item['image_path'] && strpos($item['image_path'], 'uploads/items/') === 0) {
            $full = __DIR__ . '/../' . $item['image_path'];
            if (is_file($full)) @unlink($full);
        }
        out(true, 'Post permanently deleted.');
    }
}

// ---------- users ----------
if (in_array($action, ['user_ban', 'user_unban'], true)) {
    if ($id === (int) $_SESSION['user_id']) out(false, "You can't change your own account here.", 400);

    $stmt = $pdo->prepare('SELECT id, role FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $target = $stmt->fetch();
    if (!$target) out(false, 'User not found.', 404);
    if ($target['role'] === 'admin') out(false, "Admin accounts can't be banned.", 400);

    $flag = $action === 'user_ban' ? 1 : 0;
    $pdo->prepare('UPDATE users SET is_banned = ? WHERE id = ?')->execute([$flag, $id]);
    // A banned user is logged out on their next request (see requireLogin in includes/auth.php)
    out(true, $flag ? 'User banned.' : 'User unbanned.');
}

// ---------- feedback ----------
if (in_array($action, ['feedback_read', 'feedback_unread', 'feedback_delete'], true)) {
    if ($action === 'feedback_delete') {
        $pdo->prepare('DELETE FROM feedback WHERE id = ?')->execute([$id]);
        out(true, 'Feedback deleted.');
    }
    $pdo->prepare('UPDATE feedback SET is_read = ? WHERE id = ?')->execute([$action === 'feedback_read' ? 1 : 0, $id]);
    out(true, 'Feedback updated.');
}

out(false, 'Unknown action.', 400);
