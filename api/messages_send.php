<?php
// api/messages_send.php
require_once __DIR__ . '/../includes/friends.php';
require_once __DIR__ . '/../includes/notifications.php';
header('Content-Type: application/json');
requireLogin(true);

$myId       = $_SESSION['user_id'];
$receiverId = (int) ($_POST['receiver_id'] ?? 0);
$body       = trim($_POST['body'] ?? '');

if ($receiverId <= 0 || $receiverId === (int) $myId) {
    echo json_encode(['success' => false, 'message' => 'Invalid recipient.']);
    exit;
}
if (!areFriends($myId, $receiverId)) {
    echo json_encode(['success' => false, 'message' => 'You can only message your friends.']);
    exit;
}

// ---------------------------------------------------------------------
// Image handling
// Messages.php sends the picked photo as a normal file upload
// (FormData field "image"  ->  $_FILES['image']).
// A base64 data URL in a regular POST field "image" is also accepted,
// so either way of sending a photo works.
// ---------------------------------------------------------------------
$imagePath    = null;
$maxImageSize = 5 * 1024 * 1024;   // 5 MB
$allowedTypes = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif',
];

$uploadDir = __DIR__ . '/../uploads/messages/';

function saveFailed($msg) {
    echo json_encode(['success' => false, 'message' => $msg]);
    exit;
}

// ---- 1) Normal file upload (what Messages.php sends) ----
if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
    $file = $_FILES['image'];

    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        saveFailed('Image is too large. Please choose a smaller photo (max 5 MB).');
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        saveFailed("Couldn't upload the image. Please try again.");
    }
    if ($file['size'] > $maxImageSize) {
        saveFailed('Image is too large. Please choose a smaller photo (max 5 MB).');
    }

    // Check that the file really is a picture (getimagesize reads the file itself, not its name)
    $info = @getimagesize($file['tmp_name']);
    if ($info === false || !isset($allowedTypes[$info['mime']])) {
        saveFailed('Only JPG, PNG, WEBP or GIF images can be sent.');
    }

    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0755, true);
    }

    $filename = 'msg_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $allowedTypes[$info['mime']];
    if (!move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
        saveFailed("Couldn't save the image. Please try again.");
    }

    $imagePath = 'uploads/messages/' . $filename;
}

// ---- 2) Base64 data URL (still supported) ----
elseif (!empty($_POST['image'])) {
    $dataUrl = trim($_POST['image']);

    if (!preg_match('/^data:image\/(jpeg|jpg|png|webp|gif);base64,([A-Za-z0-9+\/]+={0,2})$/', $dataUrl, $matches)) {
        saveFailed('Invalid image format. Please try a different photo.');
    }

    // Cap on the encoded string length (~5MB decoded, base64 adds ~33%)
    if (strlen($dataUrl) > 7 * 1024 * 1024) {
        saveFailed('Image is too large. Please choose a smaller photo (max 5 MB).');
    }

    $imageData = base64_decode($matches[2], true);
    if ($imageData === false) {
        saveFailed("Couldn't process that image. Please try a different photo.");
    }

    $ext = $matches[1] === 'jpeg' ? 'jpg' : $matches[1];

    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0755, true);
    }

    $filename = 'msg_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (file_put_contents($uploadDir . $filename, $imageData) === false) {
        saveFailed("Couldn't save the image. Please try again.");
    }

    $imagePath = 'uploads/messages/' . $filename;
}

if ($body === '' && $imagePath === null) {
    echo json_encode(['success' => false, 'message' => 'Please write a message or attach an image.']);
    exit;
}

$stmt = $pdo->prepare('INSERT INTO messages (sender_id, receiver_id, body, image_path) VALUES (?, ?, ?, ?)');
$stmt->execute([$myId, $receiverId, $body !== '' ? $body : null, $imagePath]);
$messageId = (int) $pdo->lastInsertId();   // read it BEFORE the notification insert below

// One "message" notification per conversation: if the receiver still has an unread one
// from this sender, update it (newest text + time) instead of adding another row.
$preview   = $body !== '' ? $body : 'sent you an image.';
$notifText = $_SESSION['username'] . ' sent you a message: "' . mb_strimwidth($preview, 0, 60, '...') . '"';
$notifLink = 'Messages.php?with=' . $myId;

$upd = $pdo->prepare("UPDATE notifications SET text = ?, created_at = NOW()
                       WHERE recipient_id = ? AND type = 'message' AND link = ? AND is_read = 0");
$upd->execute([$notifText, $receiverId, $notifLink]);
if ($upd->rowCount() === 0) {
    createNotification($receiverId, 'message', $notifText, $notifLink);
}

echo json_encode([
    'success' => true,
    'message' => [
        'id'        => $messageId,
        'senderId'  => (int) $myId,
        'body'      => $body !== '' ? h($body) : null,
        'image'     => $imagePath,
        'createdAt' => date('c'),
    ],
]);
