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

$s = $conn->prepare('SELECT item_id, user_id FROM item_delete_requests WHERE id=? AND status="pending" LIMIT 1');
$s->bind_param('i', $req_id);
$s->execute();
$r = $s->get_result()->fetch_assoc();
$s->close();

if (!$r) {
    $_SESSION['flash'] = 'Request not found.';
    header('Location: manage_requests.php');
    exit();
}

$s2 = $conn->prepare('SELECT item_name FROM items WHERE id=? LIMIT 1');
$s2->bind_param('i', $r['item_id']);
$s2->execute();
$s2->bind_result($iname);
$s2->fetch();
$s2->close();

$del = $conn->prepare('DELETE FROM items WHERE id=?');
$del->bind_param('i', $r['item_id']);
$del->execute();
$del->close();

$appr = 'approved';
$now  = date('Y-m-d H:i:s');

$upd = $conn->prepare('UPDATE item_delete_requests SET status=?, reviewed_at=? WHERE id=?');
$upd->bind_param('ssi', $appr, $now, $req_id);
$upd->execute();
$upd->close();

addNotification($conn, $r['user_id'], 'delete_approved', "Your deletion request for '{$iname}' was approved.", $r['item_id'], true, false);
audit_log($conn, 'admin', $admin_id, $admin, 'approve_delete', $iname, "Delete request ID:{$req_id}");

$_SESSION['flash'] = "Item '{$iname}' permanently deleted.";
header('Location: manage_requests.php');
exit();
