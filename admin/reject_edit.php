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
$req_id   = (int)($_POST['req_id'] ?? 0);

if ($req_id <= 0) {
    header('Location: manage_requests.php');
    exit();
}

$s = $conn->prepare('SELECT item_id, user_id, new_item_name FROM item_edit_requests WHERE id=? AND status="pending" LIMIT 1');
$s->bind_param('i', $req_id);
$s->execute();
$r = $s->get_result()->fetch_assoc();
$s->close();

if (!$r) {
    $_SESSION['flash'] = 'Request not found.';
    header('Location: manage_requests.php');
    exit();
}

$rej = 'rejected';
$now = date('Y-m-d H:i:s');

$upd = $conn->prepare('UPDATE item_edit_requests SET status=?, reviewed_at=? WHERE id=?');
$upd->bind_param('ssi', $rej, $now, $req_id);
$upd->execute();
$upd->close();

addNotification($conn, $r['user_id'], 'edit_rejected', "Your edit request for '{$r['new_item_name']}' was not approved.", $r['item_id'], true, false);
audit_log($conn, 'admin', $admin_id, $admin, 'reject_edit', $r['new_item_name'], "Edit request ID:{$req_id}");

$_SESSION['flash'] = "Edit request rejected.";
header('Location: manage_requests.php');
exit();
