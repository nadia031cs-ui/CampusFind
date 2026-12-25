<?php
// api/admin_list.php — read-only data for the admin panel (admin only)
// GET ?section=stats | posts | users | feedback   (+ optional status / q / filter)
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');
requireAdmin(true);

$section = $_GET['section'] ?? 'stats';
$q       = trim($_GET['q'] ?? '');
$like    = '%' . addcslashes($q, '%_\\') . '%';

if ($section === 'stats') {
    $row = $pdo->query(
        "SELECT
           (SELECT COUNT(*) FROM items WHERE status = 'pending')  AS pending_posts,
           (SELECT COUNT(*) FROM items WHERE status = 'approved') AS approved_posts,
           (SELECT COUNT(*) FROM items WHERE status = 'removed')  AS removed_posts,
           (SELECT COUNT(*) FROM users)                           AS total_users,
           (SELECT COUNT(*) FROM users WHERE is_banned = 1)       AS banned_users,
           (SELECT COUNT(*) FROM feedback WHERE is_read = 0)      AS unread_feedback"
    )->fetch();
    echo json_encode(['success' => true, 'stats' => array_map('intval', $row)]);
    exit;
}

if ($section === 'posts') {
    $status = $_GET['status'] ?? 'pending';
    $where  = [];
    $params = [];
    if (in_array($status, ['pending', 'approved', 'removed'], true)) {
        $where[]  = 'items.status = ?';
        $params[] = $status;
    }
    if ($q !== '') {
        $where[] = '(items.description LIKE ? OR items.location LIKE ? OR users.full_name LIKE ?)';
        array_push($params, $like, $like, $like);
    }
    $sql = 'SELECT items.id, items.post_type, items.description, items.location, items.item_date,
                   items.item_type, items.image_path, items.status, items.created_at,
                   users.id AS user_id, users.full_name, users.email
            FROM items JOIN users ON users.id = items.user_id'
         . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
         . ' ORDER BY items.created_at DESC LIMIT 200';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $posts = array_map(function ($r) {
        $r['id']      = (int) $r['id'];
        $r['user_id'] = (int) $r['user_id'];
        // only ever hand out images that live in our own uploads folder
        $r['image_path'] = (is_string($r['image_path']) && strpos($r['image_path'], 'uploads/items/') === 0) ? $r['image_path'] : null;
        return $r;
    }, $stmt->fetchAll());
    echo json_encode(['success' => true, 'posts' => $posts]);
    exit;
}

if ($section === 'users') {
    $where  = [];
    $params = [];
    if ($q !== '') {
        $where[] = '(users.full_name LIKE ? OR users.email LIKE ? OR users.student_id LIKE ?)';
        array_push($params, $like, $like, $like);
    }
    // photo is deliberately not selected: some rows hold huge base64 images
    $sql = 'SELECT users.id, users.full_name, users.email, users.student_id, users.department,
                   users.role, users.is_banned, users.created_at,
                   (SELECT COUNT(*) FROM items WHERE items.user_id = users.id) AS post_count
            FROM users'
         . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
         . ' ORDER BY users.created_at DESC LIMIT 300';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $users = array_map(function ($r) {
        $r['id']         = (int) $r['id'];
        $r['is_banned']  = (int) $r['is_banned'];
        $r['post_count'] = (int) $r['post_count'];
        return $r;
    }, $stmt->fetchAll());
    echo json_encode(['success' => true, 'users' => $users, 'me' => (int) $_SESSION['user_id']]);
    exit;
}

if ($section === 'feedback') {
    $rows = $pdo->query('SELECT id, user_id, name, email, message, is_read, created_at FROM feedback ORDER BY created_at DESC LIMIT 200')->fetchAll();
    $rows = array_map(function ($r) {
        $r['id']      = (int) $r['id'];
        $r['is_read'] = (int) $r['is_read'];
        return $r;
    }, $rows);
    echo json_encode(['success' => true, 'feedback' => $rows]);
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Unknown section.']);
