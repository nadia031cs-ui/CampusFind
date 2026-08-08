<?php
// api/items_comment_add.php — POST item_id, body → adds a comment, returns it + new count
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');
requireLogin(true);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$myId   = $_SESSION['user_id'];
$itemId = isset($_POST['item_id']) ? (int) $_POST['item_id'] : 0;
$body   = isset($_POST['body']) ? trim($_POST['body']) : '';

if ($itemId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid item.']);
    exit;
}
if ($body === '') {
    echo json_encode(['success' => false, 'message' => 'Comment cannot be empty.']);
    exit;
}
if (mb_strlen($body) > 500) {
    echo json_encode(['success' => false, 'message' => 'Comment is too long (max 500 characters).']);
    exit;
}

try {
    // Confirm the item still exists before attaching a comment to it
    $check = $pdo->prepare('SELECT user_id FROM items WHERE id = ?');
    $check->execute([$itemId]);
    $item = $check->fetch();
    if (!$item) {
        echo json_encode(['success' => false, 'message' => 'This post no longer exists.']);
        exit;
    }

    $stmt = $pdo->prepare('INSERT INTO comments (item_id, user_id, body) VALUES (?, ?, ?)');
    $stmt->execute([$itemId, $myId, $body]);
    $commentId = (int) $pdo->lastInsertId();

    // Notify the item owner (unless they're commenting on their own post)
    if ((int) $item['user_id'] !== (int) $myId) {
        $notify = $pdo->prepare(
            'INSERT INTO notifications (recipient_id, type, text, link) VALUES (?, ?, ?, ?)'
        );
        $notify->execute([
            $item['user_id'],
            'comment',
            'Someone commented on your post.',
            'Home_Feed.php#post-' . $itemId,
        ]);
    }

    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM comments WHERE item_id = ?');
    $countStmt->execute([$itemId]);
    $count = (int) $countStmt->fetchColumn();

    $userStmt = $pdo->prepare('SELECT full_name, photo FROM users WHERE id = ?');
    $userStmt->execute([$myId]);
    $user = $userStmt->fetch();

    echo json_encode([
        'success' => true,
        'comment' => [
            'id'           => $commentId,
            'body'         => $body,
            'createdAt'    => date('Y-m-d H:i:s'),
            'userId'       => (int) $myId,
            'username'     => $user['full_name'],
            'profileImage' => $user['photo'] ?: 'default-profile.png',
        ],
        'commentsCount' => $count,
    ]);

} catch (Throwable $e) {
    error_log('items_comment_add.php error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not post comment.']);
}
