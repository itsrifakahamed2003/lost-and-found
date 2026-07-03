<?php
// Removes a deletion request from the list (admin cleanup).
// This only deletes the request record — it does NOT delete the live item.
include '../includes/admin_auth.php';
require_once '../includes/config.php';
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

$s = $conn->prepare('SELECT item_id FROM item_delete_requests WHERE id=? LIMIT 1');
$s->bind_param('i', $req_id);
$s->execute();
$s->bind_result($item_id);
$found = $s->fetch();
$s->close();

if (!$found) {
    $_SESSION['flash'] = 'Request not found.';
    header('Location: manage_requests.php');
    exit();
}

// The item may already be gone (if the deletion was approved); look it up best-effort for the log.
$iname = '';
$s2 = $conn->prepare('SELECT item_name FROM items WHERE id=? LIMIT 1');
$s2->bind_param('i', $item_id);
$s2->execute();
$s2->bind_result($iname);
$s2->fetch();
$s2->close();

$del = $conn->prepare('DELETE FROM item_delete_requests WHERE id=?');
$del->bind_param('i', $req_id);
$del->execute();
$del->close();

audit_log($conn, 'admin', $admin_id, $admin, 'delete_delete_request', (string)$iname, "Delete request ID:{$req_id}");

$_SESSION['flash'] = 'Deletion request removed from the list.';
header('Location: manage_requests.php');
exit();
