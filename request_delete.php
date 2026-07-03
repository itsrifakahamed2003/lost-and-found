<?php
include 'includes/auth.php';
require_once 'includes/config.php';
include 'includes/notifications.php';
include 'includes/audit.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: my_items.php');
    exit();
}

if (!csrf_verify()) {
    csrf_abort();
}

$user_id   = (int)$_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? '';
$item_id   = (int)($_POST['item_id'] ?? 0);
$reason    = trim($_POST['reason'] ?? '');

if ($item_id <= 0) {
    header('Location: my_items.php');
    exit();
}

$s = $conn->prepare('SELECT item_name FROM items WHERE id=? AND user_id=? LIMIT 1');
$s->bind_param('ii', $item_id, $user_id);
$s->execute();
$s->store_result();

if ($s->num_rows !== 1) {
    $s->close();
    header('Location: my_items.php');
    exit();
}

$s->bind_result($iname);
$s->fetch();
$s->close();

$chk = $conn->prepare('SELECT COUNT(*) FROM item_delete_requests WHERE item_id=? AND status="pending"');
$chk->bind_param('i', $item_id);
$chk->execute();
$chk->bind_result($dup);
$chk->fetch();
$chk->close();

if ($dup) {
    $_SESSION['flash'] = 'A deletion request already exists for this item.';
    header('Location: my_items.php');
    exit();
}

$ins = $conn->prepare('INSERT INTO item_delete_requests (item_id, user_id, reason) VALUES (?,?,?)');
$ins->bind_param('iis', $item_id, $user_id, $reason);
$ins->execute();
$ins->close();

// Notify the USER only (their own confirmation)
addNotification($conn, $user_id, 'delete_request', "Your deletion request for '{$iname}' is awaiting admin approval.", $item_id, true, false);
// Notify the ADMIN only (separate row, admin-worded message, never shown to the user)
addNotification($conn, $user_id, 'delete_request', "{$user_name} requested deletion of '{$iname}' — needs review.", $item_id, false, true);
audit_log($conn, 'user', $user_id, $user_name, 'delete_request', $iname, "Item ID:{$item_id}");

$_SESSION['flash'] = 'Deletion request submitted. Admin will review it.';
header('Location: my_items.php');
exit();
