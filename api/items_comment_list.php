<?php
// api/items_comment_list.php — GET ?item_id=123 → list of comments for that item
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');
requireLogin(true);

$itemId = isset($_GET['item_id']) ? (int) $_GET['item_id'] : 0;

if ($itemId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid item.']);
    exit;
}

try {
    $stmt = $pdo->prepare(
        'SELECT c.id, c.body, c.created_at, c.user_id,
                u.full_name AS username, u.photo AS profileImage
         FROM comments c
         JOIN users u ON u.id = c.user_id
         WHERE c.item_id = ?
         ORDER BY c.created_at ASC'
    );
    $stmt->execute([$itemId]);
    $rows = $stmt->fetchAll();

    $comments = array_map(function ($row) {
        return [
            'id'            => (int) $row['id'],
            'body'          => $row['body'],
            'createdAt'     => $row['created_at'],
            'userId'        => (int) $row['user_id'],
            'username'      => $row['username'],
            'profileImage'  => $row['profileImage'] ?: 'default-profile.png',
        ];
    }, $rows);

    echo json_encode(['success' => true, 'comments' => $comments]);

} catch (Throwable $e) {
    error_log('items_comment_list.php error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not load comments.']);
}
