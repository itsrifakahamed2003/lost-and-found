<?php
// ============================================================
// FILE: includes/admin_navbar.php
// PURPOSE: The navigation bar shown on ALL admin panel pages.
//          Include this after setting the variables below.
//
// VARIABLES TO SET BEFORE INCLUDING:
//   $adminNavTitle  (string) — page title shown in the logo area
//   $activeAdminNav (string) — which nav link to highlight as active
//                              values: 'dashboard' | 'items' | 'requests'
//                                      | 'users' | 'logs' | 'notifications'
//   $unread         (int)    — number of unread admin notifications
//   $navReqCount    (int)    — number of pending edit+delete requests (optional,
//                              auto-calculated here if not set by the page)
//
// EXAMPLE (at top of an admin page):
//   $adminNavTitle  = 'Manage Items';
//   $activeAdminNav = 'items';
//   include '../includes/admin_navbar.php';
// ============================================================

// Use defaults if the calling page didn't set these variables
$adminNavTitle  = $adminNavTitle ?? 'Admin Panel';
$activeAdminNav = $activeAdminNav ?? '';
$unreadCount    = (int)($unread ?? 0);
$adminName      = $_SESSION['admin'] ?? 'Admin';

// ── Pending Requests Count ──────────────────────────────────
// Count how many edit requests + delete requests are still pending.
// This number appears as a badge on the "Requests" nav link.
// If $navReqCount was already set by the page, skip the query.
if (!isset($navReqCount)) {
    $navReqCount = 0;
    if (isset($conn)) {
        $qReqs = $conn->query("
            SELECT
                (SELECT COUNT(*) FROM item_edit_requests WHERE status='pending') +
                (SELECT COUNT(*) FROM item_delete_requests WHERE status='pending')
            AS total_reqs
        ");
        if ($qReqs) {
            $rReqs = $qReqs->fetch_assoc();
            $navReqCount = (int)($rReqs['total_reqs'] ?? 0);
        }
    }
}
?>

<!-- ============================================================
     ADMIN NAVIGATION BAR
     All links use absolute paths (<?= BASE_URL ?>/admin/...)
     so they work correctly from any admin page depth.
     ============================================================ -->
<div class="navbar admin-navbar">

    <!-- Logo area — shows the page title and logged-in admin name -->
    <div class="logo">
        <div class="logo-icon"><i class="fas fa-shield-alt"></i></div>
        <h3><?= htmlspecialchars($adminNavTitle) ?></h3>
        <span class="admin-badge">
            <?php if ($activeAdminNav === 'dashboard'): ?>
                <!-- Green dot shown only on the Dashboard page -->
                <i class="fas fa-circle icon-dot-ok"></i>
            <?php endif; ?>
            <?= htmlspecialchars($adminName) ?>
        </span>
    </div>

    <!-- Navigation links — class="active" highlights the current page -->
    <div class="nav-links admin-nav-links">

        <!-- Home — goes to the public-facing home page -->
        <a href="<?= BASE_URL ?>/index.php"><i class="fas fa-home"></i> Home</a>

        <!-- Dashboard — admin overview with stats and quick actions -->
        <a href="<?= BASE_URL ?>/admin/dashboard.php"<?= $activeAdminNav === 'dashboard' ? ' class="active"' : '' ?>>
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>

        <!-- Items — approve/reject/delete found items -->
        <a href="<?= BASE_URL ?>/admin/manage_items.php"<?= $activeAdminNav === 'items' ? ' class="active"' : '' ?>>
            <i class="fas fa-boxes"></i> Items
        </a>

        <!-- Requests — review user edit and delete requests -->
        <!-- Shows a red badge with the count of pending requests -->
        <a href="<?= BASE_URL ?>/admin/manage_requests.php"<?= $activeAdminNav === 'requests' ? ' class="active"' : '' ?>>
            <i class="fas fa-tasks"></i> Requests
            <?php if ($navReqCount > 0): ?>
                <span class="nav-req-count"><?= $navReqCount ?></span>
            <?php endif; ?>
        </a>

        <!-- Users — view all registered users, see their items, delete accounts -->
        <a href="<?= BASE_URL ?>/admin/manage_users.php"<?= $activeAdminNav === 'users' ? ' class="active"' : '' ?>>
            <i class="fas fa-users"></i> Users
        </a>

        <!-- Logs — full audit trail of all admin and user actions -->
        <a href="<?= BASE_URL ?>/admin/activity_log.php"<?= $activeAdminNav === 'logs' ? ' class="active"' : '' ?>>
            <i class="fas fa-history"></i> Logs
        </a>

        <!-- Alerts — admin notifications (item submitted, requests, etc.) -->
        <!-- Shows a badge with unread count -->
        <a href="<?= BASE_URL ?>/admin/admin_notifications.php" class="nb<?= $activeAdminNav === 'notifications' ? ' active' : '' ?>">
            <i class="fas fa-bell"></i> Alerts
            <?php if ($unreadCount > 0): ?><span class="bc"><?= $unreadCount ?></span><?php endif; ?>
        </a>

        <!-- Logout — destroys the admin session and redirects to login -->
        <a href="<?= BASE_URL ?>/admin/logout.php" class="btn-logout">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>

    </div>
</div>
