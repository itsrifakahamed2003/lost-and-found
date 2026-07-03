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

$s = $conn->prepare('SELECT * FROM item_edit_requests WHERE id=? AND status="pending" LIMIT 1');
$s->bind_param('i', $req_id);
$s->execute();
$r = $s->get_result()->fetch_assoc();
$s->close();

if (!$r) {
    $_SESSION['flash'] = 'Request not found.';
    header('Location: manage_requests.php');
    exit();
}

$appr = 'approved';
$now  = date('Y-m-d H:i:s');

$new_category = $r['new_category'] ?? 'General';

$upd = $conn->prepare('UPDATE items SET item_name=?, description=?, category=?, location=?, found_date=?, contact=?, image=?, image2=?, image3=?, status="approved" WHERE id=?');
$upd->bind_param(
    'sssssssssi',
    $r['new_item_name'],
    $r['new_description'],
    $new_category,
    $r['new_location'],
    $r['new_found_date'],
    $r['new_contact'],
    $r['new_image'],
    $r['new_image2'],
    $r['new_image3'],
    $r['item_id']
);
$upd->execute();
$upd->close();

$upd2 = $conn->prepare('UPDATE item_edit_requests SET status=?, reviewed_at=? WHERE id=?');
$upd2->bind_param('ssi', $appr, $now, $req_id);
$upd2->execute();
$upd2->close();

addNotification($conn, $r['user_id'], 'edit_approved', "Your edit for '{$r['new_item_name']}' was approved and is now live.", $r['item_id'], true, false);
audit_log($conn, 'admin', $admin_id, $admin, 'approve_edit', $r['new_item_name'], "Edit request ID:{$req_id}");

$_SESSION['flash'] = "Edit approved and applied.";
header('Location: manage_requests.php');
exit();
