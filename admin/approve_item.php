<?php
include '../includes/admin_auth.php';
require_once '../includes/config.php';
include '../includes/notifications.php';
include '../includes/audit.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
    csrf_abort();
}

$admin_id = (int)($_SESSION['admin_id'] ?? 1);
$admin    = $_SESSION['admin'];
$id       = (int)($_POST['item_id'] ?? 0);

if ($id <= 0) {
    header('Location: manage_items.php');
    exit();
}

$s = $conn->prepare('SELECT item_name, user_id FROM items WHERE id=? LIMIT 1');
$s->bind_param('i', $id);
$s->execute();
$s->bind_result($name, $uid);
$s->fetch();
$s->close();

$ap = 'approved';
$stmt = $conn->prepare('UPDATE items SET status=? WHERE id=?');
$stmt->bind_param('si', $ap, $id);
$stmt->execute();
$stmt->close();

addNotification($conn, $uid, 'item_approved', "Your item '{$name}' has been approved and is now publicly visible.", $id, true, false);
audit_log($conn, 'admin', $admin_id, $admin, 'approve_item', $name, "Item ID:{$id}");

$_SESSION['flash'] = "Item '{$name}' approved.";
header('Location: manage_items.php');
exit();
