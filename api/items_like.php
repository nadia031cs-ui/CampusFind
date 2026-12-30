<?php
// api/items_like.php
require_once __DIR__ . '/../includes/notifications.php';
header('Content-Type: application/json');
requireLogin(true);

$itemId = (int) ($_POST['id'] ?? 0);
if ($itemId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid post.']);
    exit;
}

// Only live posts can be liked (not ones waiting for approval or removed by an admin)
$item = $pdo->prepare("SELECT id, user_id FROM items WHERE id = ? AND status = 'approved'");
$item->execute([$itemId]);
$item = $item->fetch();
if (!$item) {
    echo json_encode(['success' => false, 'message' => 'Post not found.']);
    exit;
}

$userId = $_SESSION['user_id'];

// Has this user already liked the post? If so, this click means UNLIKE.
$existing = $pdo->prepare('SELECT id FROM item_likes WHERE item_id = ? AND user_id = ?');
$existing->execute([$itemId, $userId]);
$existing = $existing->fetch();

try {
    $pdo->beginTransaction();

    if ($existing) {
        $pdo->prepare('DELETE FROM item_likes WHERE id = ?')->execute([$existing['id']]);
        $pdo->prepare('UPDATE items SET likes_count = GREATEST(likes_count - 1, 0) WHERE id = ?')->execute([$itemId]);
        $liked = false;
    } else {
        $pdo->prepare('INSERT INTO item_likes (item_id, user_id) VALUES (?, ?)')->execute([$itemId, $userId]);
        $pdo->prepare('UPDATE items SET likes_count = likes_count + 1 WHERE id = ?')->execute([$itemId]);
        $liked = true;
    }

    $pdo->commit();

    if ($liked && (int) $item['user_id'] !== (int) $userId) {
        createNotification($item['user_id'], 'like', $_SESSION['username'] . ' liked your post.', 'Home_Feed.php');
    }

    $count = $pdo->prepare('SELECT likes_count FROM items WHERE id = ?');
    $count->execute([$itemId]);
    echo json_encode([
        'success' => true,
        'liked'   => $liked,
        'likes'   => (int) $count->fetch()['likes_count']
    ]);
} catch (PDOException $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Something went wrong. Please try again.']);
}
