<?php
include '../includes/admin_auth.php';
require_once '../includes/config.php';
include '../includes/audit.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
    csrf_abort();
}

$admin_id = (int)($_SESSION['admin_id'] ?? 1);
$admin    = $_SESSION['admin'];
$uid      = (int)($_POST['user_id'] ?? 0);

if ($uid <= 0) {
    header('Location: manage_users.php');
    exit();
}

$s = $conn->prepare('SELECT name FROM users WHERE id=? LIMIT 1');
$s->bind_param('i', $uid);
$s->execute();
$s->bind_result($uname);
$s->fetch();
$s->close();

$d = $conn->prepare('DELETE FROM users WHERE id=?');
$d->bind_param('i', $uid);
$d->execute();
$d->close();

audit_log($conn, 'admin', $admin_id, $admin, 'delete_user', $uname, "User ID:{$uid} deleted");

$_SESSION['flash'] = "User '{$uname}' deleted.";
header('Location: manage_users.php');
exit();
