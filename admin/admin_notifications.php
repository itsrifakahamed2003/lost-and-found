<?php
include '../includes/admin_auth.php';
require_once '../includes/config.php';
include '../includes/notifications.php';

$admin    = $_SESSION['admin'];
$admin_id = (int)($_SESSION['admin_id'] ?? 1);

if (isset($_GET['mark_all'])) {
    markAllAsRead($conn, $admin_id, 'admin');
    header('Location: admin_notifications.php');
    exit();
}

if (isset($_GET['read']) && ctype_digit($_GET['read'])) {
    markAsRead($conn, (int)$_GET['read'], $admin_id, 'admin');
    header('Location: admin_notifications.php');
    exit();
}

$unread = getUnreadCount($conn, $admin_id, 'admin');
$notifs = getNotifications($conn, $admin_id, 100, 'admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head_admin.php'; ?>
    <title>Notifications | Admin</title>
</head>
<body>
<?php 
$adminNavTitle = 'Admin Notifications'; 
$activeAdminNav = 'notifications'; 
include '../includes/admin_navbar.php'; 
?>

    <div class="container">
        <div class="section-header">
            <h2><i class="fas fa-bell"></i> Admin Notifications</h2>
            <?php if ($unread > 0): ?>
                <a href="?mark_all=1" class="mark-all-btn">
                    <i class="fas fa-check-double"></i> Mark all read
                </a>
            <?php endif; ?>
        </div>

        <?php if ($notifs): ?>
            <div class="notif-list">
                <?php
                $icons = [
                    'item_added'      => ['ni-added', 'fa-plus-circle'],
                    'edit_request'    => ['ni-updated', 'fa-edit'],
                    'item_approved'   => ['ni-approved', 'fa-check-circle'],
                    'item_rejected'   => ['ni-deleted', 'fa-times-circle'],
                    'edit_approved'   => ['ni-approved', 'fa-check-circle'],
                    'edit_rejected'   => ['ni-deleted', 'fa-times-circle'],
                    'delete_request'  => ['ni-deleted', 'fa-trash'],
                    'delete_approved' => ['ni-deleted', 'fa-trash-alt'],
                    'delete_rejected' => ['ni-updated', 'fa-times'],
                ];

                foreach ($notifs as $n):
                    $ic = $icons[$n['type']] ?? ['ni-default', 'fa-bell'];
                    $unread = !$n['admin_viewed'];
                ?>
                    <a href="?read=<?= $n['id'] ?>" class="notif-item <?= $unread ? 'unread' : '' ?>">
                        <div class="notif-icon <?= $ic[0] ?>"><i class="fas <?= $ic[1] ?>"></i></div>
                        <div class="notif-content">
                            <p><?= htmlspecialchars($n['message']) ?></p>
                            <div class="notif-time">
                                <?= $unread ? '<span class="unread-dot"></span>' : '' ?>
                                <i class="fas fa-clock"></i> <?= timeAgo($n['created_at']) ?>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-bell-slash"></i>
                <p>No notifications yet.</p>
            </div>
        <?php endif; ?>
    </div>

    <footer>&copy; <?= date('Y') ?> Admin Panel</footer>

    <script src="../js/app.js"></script>
    <script src="../js/admin.js"></script>
</body>
</html>