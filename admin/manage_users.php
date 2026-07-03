<?php
// ============================================================
// FILE: admin/manage_users.php
// PURPOSE: Admin page to view all registered users.
//          Each user card shows: name, email, item count, join date, status.
//          Actions: View Items (→ view_user_items.php) | Delete user account.
// ============================================================

include '../includes/admin_auth.php';  // Redirect to login if not admin
require_once '../includes/config.php';
include '../includes/notifications.php'; // For getUnreadCount()

$admin    = $_SESSION['admin'];
$admin_id = (int)($_SESSION['admin_id'] ?? 1);
$unread   = getUnreadCount($conn, $admin_id, 'admin');

// ============================================================
// DATABASE QUERY — fetch all users with their item count
// Uses a subquery to count items per user without a separate query.
// ============================================================
$stmt = $conn->prepare('
    SELECT u.*, (SELECT COUNT(*) FROM items WHERE user_id = u.id) AS item_count
    FROM users u
    ORDER BY u.created_at DESC
');
$stmt->execute();
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ── Flash message (e.g. "User deleted") set by delete_user.php ──
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head_admin.php'; ?>
    <title>Manage Users | Admin</title>
</head>
<body>

<?php
$adminNavTitle  = 'Manage Users';
$activeAdminNav = 'users'; // Highlights "Users" in the admin navbar
include '../includes/admin_navbar.php';
?>

    <div class="container">

        <!-- Flash message after a delete action -->
        <?php if ($flash): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i><?= htmlspecialchars($flash) ?></div>
        <?php endif; ?>

        <!-- Page header with total user count and search input -->
        <div class="section-header">
            <h2><i class="fas fa-users"></i> Registered Users (<?= count($users) ?>)</h2>
            <!-- Search input filters cards in real-time via JS (admin.js) -->
            <input type="text" id="userSearch" placeholder="Search users..." class="search-input">
        </div>

        <!-- ============================================================
             USERS GRID — one card per user
             ============================================================ -->
        <div class="admin-grid">
            <?php foreach ($users as $u):
                $st = $u['is_banned'] ? 'banned' : 'active'; // Status string for styling
            ?>
                <!-- data-user-row used by userSearch JS filter -->
                <div class="admin-card" data-user-row>
                    <div class="acard-body">

                        <!-- User's full name -->
                        <div class="acard-title"><?= htmlspecialchars($u['name']) ?></div>

                        <!-- User's email address -->
                        <div class="acard-desc"><?= htmlspecialchars($u['email']) ?></div>

                        <!-- Number of items this user has submitted -->
                        <div class="finder-strip"><i class="fas fa-box"></i> <?= $u['item_count'] ?> items</div>

                        <!-- Date the user registered -->
                        <div class="acard-meta"><i class="fas fa-clock"></i> Joined <?= date('M d, Y', strtotime($u['created_at'])) ?></div>

                        <!-- ── Action Buttons ───────────────────────────────────
                             Status badge  — shows Active or Banned (not clickable)
                             View Items    — links to view_user_items.php?user_id=X
                             Delete        — opens confirmation modal → delete_user.php
                             ────────────────────────────────────────────────────── -->
                        <div class="acard-actions">

                            <!-- Active/Banned status badge (disabled, just informational) -->
                            <span class="abtn abtn-disabled <?= $u['is_banned'] ? 'status-banned' : 'status-active' ?>">
                                <?= $u['is_banned'] ? 'Banned' : 'Active' ?>
                            </span>

                            <!-- View Items: goes to a dedicated page listing all items by this user -->
                            <a href="<?= BASE_URL ?>/admin/view_user_items.php?user_id=<?= $u['id'] ?>" class="abtn abtn-view">
                                <i class="fas fa-eye"></i> View Items
                            </a>

                            <!-- Delete: opens the modal, passes user id and name to JS -->
                            <button class="abtn abtn-delete"
                                    onclick="openModal('del_user',<?= $u['id'] ?>,<?= htmlspecialchars(json_encode($u['name']), ENT_QUOTES, 'UTF-8') ?>)">
                                <i class="fas fa-trash"></i> Delete
                            </button>

                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    </div>

    <footer>&copy; <?= date('Y') ?> Admin Panel</footer>

    <!-- ============================================================
         CONFIRMATION MODAL — used for the Delete User action
         openModal('del_user', id, name) in admin.js sets:
           - Form action to delete_user.php
           - Hidden user_id input
           - Modal title and message
         ============================================================ -->
    <div class="modal-bg" id="adminModal">
        <div class="modal-box">
            <i id="micon" class="modal-icon"></i>
            <h3 id="mtitle"></h3>
            <p id="mmsg"></p>
            <form method="POST" id="mform">
                <?= csrf_field() ?>
                <input type="hidden" name="user_id" id="mid">
                <div class="modal-footer">
                    <button type="button" class="modal-cancel" onclick="closeModal()">Cancel</button>
                    <button type="submit" id="mokbtn" class="modal-confirm blue">OK</button>
                </div>
            </form>
        </div>
    </div>

    <script src="../js/app.js"></script>
    <script src="../js/admin.js"></script>
</body>
</html>
