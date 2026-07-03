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

$rej = 'rejected';
$stmt = $conn->prepare('UPDATE items SET status=? WHERE id=?');
$stmt->bind_param('si', $rej, $id);
$stmt->execute();
$stmt->close();

addNotification($conn, $uid, 'item_rejected', "Your item '{$name}' was not approved. Please review and resubmit.", $id, true, false);
audit_log($conn, 'admin', $admin_id, $admin, 'reject_item', $name, "Item ID:{$id}");

$_SESSION['flash'] = "Item '{$name}' rejected.";
header('Location: manage_items.php');
exit();
