<?php
// api/profile_update.php — shared by Edit Profile.php (full form + photo) and Settings.php (subset of fields)
//
// Photo handling: the client already compresses/crops the image into a JPEG
// data URL via canvas (compressImage() in Edit Profile.php) before it ever
// reaches this file, the same pattern used elsewhere in this codebase.
// The server just validates and stores that string — no GD, no
// getimagesize(), no HEIC/format detection needed here.

require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');
requireLogin(true);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$myId = $_SESSION['user_id'];

try {

    $fields = [];
    $params = [];

    if (isset($_POST['full_name']) && trim($_POST['full_name']) !== '') {
        $fields[] = 'full_name = ?';
        $params[] = trim($_POST['full_name']);
    }
    if (isset($_POST['student_id'])) {
        $fields[] = 'student_id = ?';
        $params[] = trim($_POST['student_id']) ?: null;
    }
    if (isset($_POST['department'])) {
        $fields[] = 'department = ?';
        $params[] = trim($_POST['department']) ?: null;
    }
    if (isset($_POST['semester'])) {
        $fields[] = 'semester = ?';
        $params[] = trim($_POST['semester']) ?: null;
    }
    if (isset($_POST['batch'])) {
        $fields[] = 'batch = ?';
        $params[] = trim($_POST['batch']) ?: null;
    }
    if (isset($_POST['phone']) && trim($_POST['phone']) !== '') {
        if (!preg_match('/^[0-9]{11}$/', trim($_POST['phone']))) {
            echo json_encode(['success' => false, 'message' => 'Phone number must contain exactly 11 digits.']);
            exit;
        }
        $fields[] = 'phone = ?';
        $params[] = trim($_POST['phone']);
    }
    if (isset($_POST['email']) && trim($_POST['email']) !== '') {
        $email = trim($_POST['email']);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
            exit;
        }
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
        $check->execute([$email, $myId]);
        if ($check->fetch()) {
            echo json_encode(['success' => false, 'message' => 'That email is already in use.']);
            exit;
        }
        $fields[] = 'email = ?';
        $params[] = $email;
    }

    // Photo: expect a data URL like "data:image/jpeg;base64,...." from the
    // client's canvas compression step. Validate the shape and a sane size
    // cap before trusting it — this is user-controlled text going straight
    // into the DB and later into an <img src="...">.
    if (isset($_POST['photo']) && trim($_POST['photo']) !== '') {

        $photo = trim($_POST['photo']);

        if (!preg_match('/^data:image\/(jpeg|jpg|png|webp|gif);base64,[A-Za-z0-9+\/]+={0,2}$/', $photo)) {
            echo json_encode(['success' => false, 'message' => "That doesn't look like a valid image. Please pick the photo again."]);
            exit;
        }

        // Cap on the encoded string length (~5MB decoded, base64 adds ~33%)
        $maxEncodedLength = 7 * 1024 * 1024;
        if (strlen($photo) > $maxEncodedLength) {
            echo json_encode(['success' => false, 'message' => 'Photo is too large. Please choose a smaller image.']);
            exit;
        }

        $fields[] = 'photo = ?';
        $params[] = $photo;
    }

    if (empty($fields)) {
        echo json_encode(['success' => false, 'message' => 'Nothing to update.']);
        exit;
    }

    $params[] = $myId;
    $stmt = $pdo->prepare('UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = ?');
    $stmt->execute($params);

    echo json_encode(['success' => true, 'message' => 'Profile updated successfully!', 'user' => currentUser()]);

} catch (Throwable $e) {
    error_log('profile_update.php error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Something went wrong while saving. Please try again.']);
}
