<?php
include '../includes/admin_auth.php';
require_once '../includes/config.php';
include '../includes/notifications.php';

$admin    = $_SESSION['admin'];
$admin_id = (int)($_SESSION['admin_id'] ?? 1);
$unread   = getUnreadCount($conn, $admin_id, 'admin');

$stmt = $conn->prepare('SELECT * FROM activity_log ORDER BY created_at DESC LIMIT 200');
$stmt->execute();
$logs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head_admin.php'; ?>
    <title>Activity Log | Admin</title>
</head>
<body>
<?php 
$adminNavTitle = 'Activity Log'; 
$activeAdminNav = 'logs'; 
include '../includes/admin_navbar.php'; 
?>

    <div class="container">
        <div class="section-header">
            <h2><i class="fas fa-history"></i> Audit Log (last 200)</h2>
        </div>

        <?php if (!$logs): ?>
            <div class="empty-state">
                <i class="fas fa-history"></i>
                <p>No activity recorded yet.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Actor</th>
                            <th>Action</th>
                            <th>Target</th>
                            <th>Details</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><?= date('Y-m-d H:i:s', strtotime($log['created_at'])) ?></td>
                                <td><?= htmlspecialchars($log['actor_type']) ?> #<?= $log['actor_id'] ?> (<?= htmlspecialchars($log['actor_name']) ?>)</td>
                                <td><strong><?= htmlspecialchars($log['action']) ?></strong></td>
                                <td><?= htmlspecialchars($log['target'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($log['details'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($log['ip_address'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <footer>&copy; <?= date('Y') ?> Admin Panel</footer>
    <script src="../js/app.js"></script>
    <script src="../js/admin.js"></script>
</body>
</html>