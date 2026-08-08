<?php
// api/items_create.php
require_once __DIR__ . '/../includes/notifications.php';
header('Content-Type: application/json');
requireLogin(true);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$description = trim($_POST['description'] ?? '');
$location    = trim($_POST['location'] ?? '');
$date        = trim($_POST['date'] ?? '');
$itemType    = trim($_POST['itemType'] ?? '');
$validTypes  = ['Electronics', 'Documents', 'Accessories', 'Books and Study Materials', 'Personal Items', 'Others'];

if ($description === '') { echo json_encode(['success' => false, 'message' => 'Please enter a description.']); exit; }
if ($location === '')    { echo json_encode(['success' => false, 'message' => 'Please enter the location.']); exit; }
if ($date === '')        { echo json_encode(['success' => false, 'message' => 'Please select a date.']); exit; }
if ($date > date('Y-m-d')) { echo json_encode(['success' => false, 'message' => "The date can't be in the future."]); exit; }
if (!in_array($itemType, $validTypes, true)) { echo json_encode(['success' => false, 'message' => 'Please select a valid item type.']); exit; }

$imagePath = null;

// The frontend compresses the picked image client-side (canvas) and sends it
// as a base64 data URL in a regular POST field named "image" — NOT as a
// multipart file upload. So we read it from $_POST, not $_FILES.
if (!empty($_POST['image'])) {
    $dataUrl = $_POST['image'];

    // Expect: data:image/jpeg;base64,xxxxx (also allow png/webp just in case)
    if (preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/', $dataUrl, $matches)) {
        $imageData = base64_decode($matches[2], true);

        if ($imageData === false) {
            echo json_encode(['success' => false, 'message' => "Couldn't process that image. Please try a different photo."]);
            exit;
        }

        // Sanity check: make sure the decoded bytes are actually a valid image
        // before writing anything to disk. getimagesizefromstring() just reads
        // the file header — unlike imagecreatefromstring(), it doesn't need the
        // GD extension enabled, so this works regardless of server config.
        if (@getimagesizefromstring($imageData) === false) {
            echo json_encode(['success' => false, 'message' => "Couldn't process that image. Please try a different photo."]);
            exit;
        }

        $uploadDir = __DIR__ . '/../uploads/items/';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $filename = 'item_' . time() . '_' . bin2hex(random_bytes(4)) . '.jpg';
        $destPath = $uploadDir . $filename;

        if (file_put_contents($destPath, $imageData) === false) {
            echo json_encode(['success' => false, 'message' => "Couldn't save the image. Please try again."]);
            exit;
        }

        $imagePath = 'uploads/items/' . $filename;
    } else {
        echo json_encode(['success' => false, 'message' => "Invalid image format. Please try a different photo."]);
        exit;
    }
}

$stmt = $pdo->prepare(
    'INSERT INTO items (user_id, description, location, item_date, item_type, image_path)
     VALUES (?, ?, ?, ?, ?, ?)'
);
$stmt->execute([$_SESSION['user_id'], $description, $location, $date, $itemType, $imagePath]);

createNotification($_SESSION['user_id'], 'post', 'Your post has been posted successfully.', 'Home_Feed.php');

echo json_encode(['success' => true, 'message' => 'Post Created Successfully!']);