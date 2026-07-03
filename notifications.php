<?php
include 'includes/auth.php';
require_once 'includes/config.php';
include 'includes/notifications.php';

$user_id = (int)$_SESSION['user_id'];

if (isset($_GET['mark_all'])) {
    markAllAsRead($conn, $user_id, 'user');
    header('Location: notifications.php');
    exit();
}

if (isset($_GET['read']) && ctype_digit($_GET['read'])) {
    markAsRead($conn, (int)$_GET['read'], $user_id, 'user');
    header('Location: notifications.php');
    exit();
}

$unreadCount = getUnreadCount($conn, $user_id);
$notifs      = getNotifications($conn, $user_id, 50, 'user');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include 'includes/head_user.php'; ?>
    <title>Notifications | Lost &amp; Found</title>
</head>
<body>
    <div class="navbar">
        <div class="logo-area">
            <div class="logo-icon"><i class="fas fa-search-location"></i></div>
            <h3>Notifications</h3>
        </div>
        <div class="nav-links">
            <a href="index.php"><i class="fas fa-home"></i> Home</a>
            <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="add_item.php"><i class="fas fa-plus-circle"></i> Add Item</a>
            <a href="browse.php"><i class="fas fa-search"></i> Browse</a>
            <a href="my_items.php"><i class="fas fa-box"></i> My Items</a>
            <a href="notifications.php" class="active nb">
                <i class="fas fa-bell"></i> Alerts
                <?php if ($unreadCount > 0): ?><span class="bc"><?= $unreadCount ?></span><?php endif; ?>
            </a>
            <a href="logout.php" class="logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <div class="container-sm">
        <div class="page-header">
            <h1><i class="fas fa-bell"></i> Your Notifications</h1>
            <?php if ($unreadCount > 0): ?>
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
                    $unread = !$n['user_viewed'];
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

    <footer>&copy; <?= date('Y') ?> Lost &amp; Found Portal</footer>

    <script src="js/app.js"></script>
    <script src="js/realtime.js"></script>
</body>
</html>