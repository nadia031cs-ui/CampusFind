<?php
// api/items_comment_list.php?item_id=123
// Returns the comments of one post, oldest first.
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');
requireLogin(true);

$itemId = (int) ($_GET['item_id'] ?? 0);
if ($itemId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid post.']);
    exit;
}

try {
    $chk = $pdo->prepare("SELECT id FROM items WHERE id = ? AND status = 'approved'");
    $chk->execute([$itemId]);
    if (!$chk->fetch()) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Post not found.']);
        exit;
    }

    $stmt = $pdo->prepare(
        'SELECT c.id, c.body, c.created_at,
                u.id AS user_id, u.full_name AS username, u.photo AS profile_image
         FROM comments c
         JOIN users u ON u.id = c.user_id
         WHERE c.item_id = ?
         ORDER BY c.created_at ASC, c.id ASC'
    );
    $stmt->execute([$itemId]);

    // Text fields are raw on purpose; the page escapes them when rendering.
    $comments = array_map(function ($r) {
        return [
            'id'           => (int) $r['id'],
            'userId'       => (int) $r['user_id'],
            'username'     => $r['username'],
            'profileImage' => $r['profile_image'],
            'body'         => $r['body'],
            'createdAt'    => $r['created_at'],
        ];
    }, $stmt->fetchAll());

    echo json_encode(['success' => true, 'comments' => $comments, 'commentsCount' => count($comments)]);
} catch (Exception $e) {
    error_log('items_comment_list.php error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not load comments.']);
}
