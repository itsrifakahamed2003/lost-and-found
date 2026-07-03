<?php
include '../includes/admin_auth.php';
require_once '../includes/config.php';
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

$s = $conn->prepare('SELECT item_name FROM items WHERE id=? LIMIT 1');
$s->bind_param('i', $id);
$s->execute();
$s->bind_result($name);
$s->fetch();
$s->close();

$stmt = $conn->prepare('DELETE FROM items WHERE id=?');
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->close();

audit_log($conn, 'admin', $admin_id, $admin, 'delete_item', $name, "Item ID:{$id} deleted by admin");

$_SESSION['flash'] = "Item '{$name}' deleted.";
header('Location: manage_items.php');
exit();
