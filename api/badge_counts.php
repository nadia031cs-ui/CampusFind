<?php
// api/badge_counts.php: lightweight counts for the navbar badges.
// One request returns everything the navbar needs (unread messages,
// pending friend requests, unread notifications).
require_once __DIR__ . '/../includes/notifications.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');
requireLogin(true);

$me = (int) $_SESSION['user_id'];

$q = $pdo->prepare('SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0');
$q->execute([$me]);
$messages = (int) $q->fetchColumn();

$q = $pdo->prepare("SELECT COUNT(*) FROM friend_requests WHERE receiver_id = ? AND status = 'pending'");
$q->execute([$me]);
$friends = (int) $q->fetchColumn();

echo json_encode([
    'success'       => true,
    'messages'      => $messages,
    'friends'       => $friends,
    'notifications' => unreadNotificationCount($me),
]);
