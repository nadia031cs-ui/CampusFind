<?php
// api/items_list.php
// Optional query params (all combinable):
//   q         free-text search over description, location, category and Lost/Found
//   type      Lost | Found                (items.post_type)
//   category  Electronics | Documents ... (items.item_type)
//   location  partial match on location
// Text fields are returned RAW on purpose: the page escapes them when it
// renders (escaping here as well would show things like "&amp;amp;").
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');
requireLogin(true);

$validPostTypes  = ['Lost', 'Found'];
$validCategories = ['Electronics', 'Documents', 'Accessories', 'Books and Study Materials', 'Personal Items', 'Others'];

$keyword  = trim($_GET['q'] ?? '');
$type     = ucfirst(strtolower(trim($_GET['type'] ?? '')));
$category = trim($_GET['category'] ?? '');
$location = trim($_GET['location'] ?? '');

if ($type !== '' && !in_array($type, $validPostTypes, true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid type filter.']);
    exit;
}
if ($category !== '' && !in_array($category, $validCategories, true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid category filter.']);
    exit;
}

// Escape LIKE wildcards so a search for "100%" or "a_b" is taken literally
$escapeLike = function ($s) { return '%' . addcslashes($s, '%_\\') . '%'; };

$where  = [];
$params = [];

// Feed shows approved posts only; an author can also see their own pending post
$where[]  = "(items.status = 'approved' OR (items.status = 'pending' AND items.user_id = ?))";
$params[] = $_SESSION['user_id'];

// Posts of banned users are hidden (they come back if the user is unbanned)
$where[] = 'users.is_banned = 0';

if ($type !== '')     { $where[] = 'items.post_type = ?'; $params[] = $type; }
if ($category !== '') { $where[] = 'items.item_type = ?'; $params[] = $category; }
if ($location !== '') { $where[] = 'items.location LIKE ?'; $params[] = $escapeLike($location); }
if ($keyword !== '') {
    $where[] = '(items.description LIKE ? OR items.location LIKE ? OR items.item_type LIKE ? OR items.post_type LIKE ?)';
    $like = $escapeLike($keyword);
    array_push($params, $like, $like, $like, $like);
}

$sql = 'SELECT items.id, items.post_type, items.description, items.location, items.item_date, items.item_type,
               items.image_path, items.likes_count, items.created_at, items.status,
               users.id AS user_id, users.full_name AS username, users.photo AS profile_image
        FROM items
        JOIN users ON users.id = items.user_id';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY items.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$likedStmt = $pdo->prepare('SELECT item_id FROM item_likes WHERE user_id = ?');
$likedStmt->execute([$_SESSION['user_id']]);
$likedIds = array_column($likedStmt->fetchAll(), 'item_id');

$items = array_map(function ($row) use ($likedIds) {
    return [
        'id'           => (int) $row['id'],
        'postType'     => $row['post_type'],
        'username'     => $row['username'],
        'profileImage' => $row['profile_image'],
        'ownerId'      => (int) $row['user_id'],
        'description'  => $row['description'],
        'location'     => $row['location'],
        'date'         => $row['item_date'],
        'itemType'     => $row['item_type'],
        'image'        => $row['image_path'] ?: null,
        'likes'        => (int) $row['likes_count'],
        'likedByMe'    => in_array((int) $row['id'], $likedIds, true),
        'createdAt'    => $row['created_at'],
        'status'       => $row['status'],   // 'approved' or 'pending' (own posts only)
    ];
}, $rows);

echo json_encode(['success' => true, 'items' => $items]);
