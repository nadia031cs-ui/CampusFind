<?php
/**
 * api/items_edit.php
 * Lets a post's owner edit post type (Lost/Found), description, location,
 * date, item type, and optionally replace the image.
 * A new image arrives as a base64 data URL in $_POST['image'] and is saved as a
 * file in uploads/items/ (same as items_create.php); the old file is removed.
 */

require_once __DIR__ . '/../includes/notifications.php'; // pulls in auth.php + config/db.php, starts the session
require_once __DIR__ . '/../config/app.php';                // REQUIRE_POST_APPROVAL

header('Content-Type: application/json');
requireLogin(true);

function respond($success, $message = '', $extra = [], $code = 200) {
    http_response_code($code);
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $extra));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'Invalid request method.', [], 405);
}

global $pdo;
$userId = (int) $_SESSION['user_id'];

$id          = (int) ($_POST['id'] ?? 0);
$postType    = ucfirst(strtolower(trim($_POST['postType'] ?? '')));   // optional
$description = trim($_POST['description'] ?? '');
$location    = trim($_POST['location'] ?? '');
$date        = trim($_POST['date'] ?? '');
$itemType    = trim($_POST['itemType'] ?? '');
$image       = trim($_POST['image'] ?? '');                            // optional data URL

$allowedTypes = ['Electronics', 'Documents', 'Accessories', 'Books and Study Materials', 'Personal Items', 'Others'];

if ($id <= 0)            respond(false, 'Missing or invalid post id.');
if ($postType !== '' && !in_array($postType, ['Lost', 'Found'], true)) respond(false, 'Invalid post type.');
if ($description === '') respond(false, 'Description is required.');
if ($location === '')    respond(false, 'Location is required.');
if (mb_strlen($location) > 150) respond(false, 'Location is too long (max 150 characters).');
if ($date === '')        respond(false, 'Date is required.');
if (!in_array($itemType, $allowedTypes, true)) respond(false, 'Please select a valid item type.');

$d = DateTime::createFromFormat('Y-m-d', $date);
if (!$d || $d->format('Y-m-d') !== $date) respond(false, 'Invalid date format.');
if ($date > date('Y-m-d')) respond(false, "The date can't be in the future.");

// Decode + validate the optional new image BEFORE touching the DB.
$newImageRel = null;
$newImageAbs = null;
if ($image !== '') {
    if (!preg_match('#^data:image/(jpeg|jpg|png|gif|webp);base64,#i', $image, $m)) {
        respond(false, 'Unsupported image type.');
    }
    $bin = base64_decode(substr($image, strlen($m[0])), true);
    if ($bin === false || $bin === '') respond(false, "Couldn't process that image.");
    if (strlen($bin) > 8 * 1024 * 1024) respond(false, 'Image is too large (max 8 MB).');

    $info = @getimagesizefromstring($bin);
    if ($info === false) respond(false, "Couldn't process that image.");
    $src = @imagecreatefromstring($bin);
    if (!$src) respond(false, "Couldn't process that image.");

    [$w, $h] = $info;
    $maxWidth = 800;
    $nw = $w > $maxWidth ? $maxWidth : $w;
    $nh = $w > $maxWidth ? (int) round($h * ($maxWidth / $w)) : $h;

    $dir = __DIR__ . '/../uploads/items/';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);

    $dst = imagecreatetruecolor($nw, $nh);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

    $filename    = 'item_' . time() . '_' . bin2hex(random_bytes(4)) . '.jpg';
    $newImageAbs = $dir . $filename;
    $ok = @imagejpeg($dst, $newImageAbs, 70);
    imagedestroy($src);
    imagedestroy($dst);
    if (!$ok) respond(false, "Couldn't save the image. Please try again.");
    $newImageRel = 'uploads/items/' . $filename;
}

try {
    // Ownership check — only the post's owner may edit it.
    $stmt = $pdo->prepare('SELECT user_id, image_path, status FROM items WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    if (!$row || $row['status'] === 'removed') {
        if ($newImageAbs) @unlink($newImageAbs);
        respond(false, 'Post not found.', [], 404);
    }
    if ((int) $row['user_id'] !== $userId) {
        if ($newImageAbs) @unlink($newImageAbs);
        respond(false, "You don't have permission to edit this post.", [], 403);
    }

    $sets   = ['description = ?', 'location = ?', 'item_date = ?', 'item_type = ?'];
    $params = [$description, $location, $date, $itemType];
    if ($postType !== '') { $sets[] = 'post_type = ?';  $params[] = $postType; }
    if ($newImageRel)     { $sets[] = 'image_path = ?'; $params[] = $newImageRel; }

    // An edited post goes back to the admin queue (otherwise an approved post could be
    // edited into anything and stay live). Admins' own edits stay published.
    $me          = currentUser();
    $isAdmin     = $me && $me['role'] === 'admin';
    $backToQueue = REQUIRE_POST_APPROVAL && !$isAdmin && $row['status'] === 'approved';
    if ($backToQueue) { $sets[] = "status = 'pending'"; }

    $params[] = $id;

    $pdo->prepare('UPDATE items SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($params);

    if ($backToQueue) {
        $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin' AND is_banned = 0")->fetchAll();
        foreach ($admins as $a) {
            if ((int) $a['id'] !== $userId) {
                createNotification((int) $a['id'], 'admin', 'An edited post is waiting for approval.', 'admin.php');
            }
        }
    }

    // Remove the replaced file (only real files under uploads/; old base64 rows are just overwritten).
    if ($newImageRel && !empty($row['image_path']) && strpos($row['image_path'], 'uploads/items/') === 0) {
        $old = __DIR__ . '/../' . $row['image_path'];
        if (is_file($old)) @unlink($old);
    }

    if ($backToQueue || $row['status'] === 'pending') {
        respond(true, 'Post updated. It will be visible in the feed again after an admin approves the changes.', ['pending' => true]);
    }
    respond(true, 'Post updated successfully.', ['pending' => false]);

} catch (Exception $e) {
    if ($newImageAbs && is_file($newImageAbs)) @unlink($newImageAbs);
    error_log('items_edit.php error: ' . $e->getMessage());
    respond(false, 'Something went wrong while saving your changes.', [], 500);
}
