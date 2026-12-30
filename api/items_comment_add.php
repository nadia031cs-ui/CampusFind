<?php
// api/items_comment_add.php   POST: item_id, body
require_once __DIR__ . '/../includes/notifications.php';
header('Content-Type: application/json');
requireLogin(true);

function fail($msg, $code = 200) {
    http_response_code($code);
    echo json_encode(['success' => false, 'message' => $msg]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Method not allowed.', 405);

$itemId = (int) ($_POST['item_id'] ?? 0);
$body   = trim($_POST['body'] ?? '');
$me     = (int) $_SESSION['user_id'];

if ($itemId <= 0)  fail('Invalid post.');
if ($body === '')  fail('Please write a comment.');
if (mb_strlen($body) > 500) fail('Comment is too long (max 500 characters).'); // comments.body is varchar(500)

try {
    $stmt = $pdo->prepare("SELECT id, user_id FROM items WHERE id = ? AND status = 'approved'");
    $stmt->execute([$itemId]);
    $item = $stmt->fetch();
    if (!$item) fail('Post not found.', 404);

    $pdo->prepare('INSERT INTO comments (item_id, user_id, body) VALUES (?, ?, ?)')
        ->execute([$itemId, $me, $body]);
    $commentId = (int) $pdo->lastInsertId();

    // Notify the post owner (not when commenting on your own post)
    if ((int) $item['user_id'] !== $me) {
        $who = $_SESSION['username'] ?? 'Someone';
        createNotification($item['user_id'], 'comment', $who . ' commented on your post.', 'Home_Feed.php#post-' . $itemId);
    }

    $cnt = $pdo->prepare('SELECT COUNT(*) AS c FROM comments WHERE item_id = ?');
    $cnt->execute([$itemId]);

    echo json_encode([
        'success'       => true,
        'message'       => 'Comment added.',
        'commentId'     => $commentId,
        'commentsCount' => (int) $cnt->fetch()['c'],
    ]);
} catch (Exception $e) {
    error_log('items_comment_add.php error: ' . $e->getMessage());
    fail('Could not post your comment.', 500);
}
