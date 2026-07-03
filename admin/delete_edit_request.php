<?php
// Removes an edit request from the list (admin cleanup).
// This only deletes the request record — it does NOT change the live item.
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

$s = $conn->prepare('SELECT new_item_name FROM item_edit_requests WHERE id=? LIMIT 1');
$s->bind_param('i', $req_id);
$s->execute();
$s->bind_result($iname);
$found = $s->fetch();
$s->close();

if (!$found) {
    $_SESSION['flash'] = 'Request not found.';
    header('Location: manage_requests.php');
    exit();
}

$del = $conn->prepare('DELETE FROM item_edit_requests WHERE id=?');
$del->bind_param('i', $req_id);
$del->execute();
$del->close();

audit_log($conn, 'admin', $admin_id, $admin, 'delete_edit_request', (string)$iname, "Edit request ID:{$req_id}");

$_SESSION['flash'] = 'Edit request removed from the list.';
header('Location: manage_requests.php');
exit();
