<?php
require_once '../includes/config.php';
include '../includes/notifications.php';

header('Content-Type: application/json');
header('Cache-Control: no-cache');

if (!isset($_SESSION['user_id']) && !isset($_SESSION['admin'])) {
    echo json_encode(['count' => 0, 'role' => 'guest']);
    exit();
}

if (isset($_SESSION['admin'])) {
    $admin_id = (int)($_SESSION['admin_id'] ?? 1);
    $count    = getUnreadCount($conn, $admin_id, 'admin');
    echo json_encode(['count' => $count, 'role' => 'admin']);
} else {
    $user_id = (int)$_SESSION['user_id'];
    $count   = getUnreadCount($conn, $user_id, 'user');
    echo json_encode(['count' => $count, 'role' => 'user']);
}
