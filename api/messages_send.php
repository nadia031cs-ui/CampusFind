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

// Image handling: the client compresses the picked image client-side (canvas)
// and sends it as a base64 data URL in a regular POST field named "image" —
// same pattern as items_create.php / profile_update.php. No GD needed here.
$imagePath = null;
if (!empty($_POST['image'])) {
    $dataUrl = trim($_POST['image']);

    if (!preg_match('/^data:image\/(jpeg|jpg|png|webp|gif);base64,([A-Za-z0-9+\/]+={0,2})$/', $dataUrl, $matches)) {
        echo json_encode(['success' => false, 'message' => "Invalid image format. Please try a different photo."]);
        exit;
    }

    // Cap on the encoded string length (~5MB decoded, base64 adds ~33%)
    $maxEncodedLength = 7 * 1024 * 1024;
    if (strlen($dataUrl) > $maxEncodedLength) {
        echo json_encode(['success' => false, 'message' => 'Image is too large. Please choose a smaller photo.']);
        exit;
    }

    $imageData = base64_decode($matches[2], true);
    if ($imageData === false) {
        echo json_encode(['success' => false, 'message' => "Couldn't process that image. Please try a different photo."]);
        exit;
    }

    $uploadDir = __DIR__ . '/../uploads/messages/';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0755, true);
    }

    $filename = 'msg_' . time() . '_' . bin2hex(random_bytes(4)) . '.jpg';
    $destPath = $uploadDir . $filename;

    if (file_put_contents($destPath, $imageData) === false) {
        echo json_encode(['success' => false, 'message' => "Couldn't save the image. Please try again."]);
        exit;
    }

    $imagePath = 'uploads/messages/' . $filename;
}

if ($body === '' && $imagePath === null) {
    echo json_encode(['success' => false, 'message' => 'Please write a message or attach an image.']);
    exit;
}

$stmt = $pdo->prepare('INSERT INTO messages (sender_id, receiver_id, body, image_path) VALUES (?, ?, ?, ?)');
$stmt->execute([$myId, $receiverId, $body !== '' ? $body : null, $imagePath]);

$preview = $body !== '' ? $body : 'sent you an image.';
createNotification($receiverId, 'message', $_SESSION['username'] . ' sent you a message: "' . mb_strimwidth($preview, 0, 60, '...') . '"', 'Messages.php?with=' . $myId);

echo json_encode([
    'success' => true,
    'message' => [
        'id'        => (int) $pdo->lastInsertId(),
        'senderId'  => (int) $myId,
        'body'      => $body !== '' ? h($body) : null,
        'image'     => $imagePath,
        'createdAt' => date('c'),
    ],
]);
