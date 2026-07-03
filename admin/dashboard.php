<?php
// ============================================================
// FILE: admin/dashboard.php
// PURPOSE: Admin panel home page — shown right after admin login.
//          Displays site-wide stats, pending request alerts,
//          and quick action links to all management sections.
// ============================================================

include '../includes/admin_auth.php';  // Redirect to login if not an admin
require_once '../includes/config.php';
include '../includes/notifications.php'; // For getUnreadCount()

$admin    = $_SESSION['admin'];                  // Admin username
$admin_id = (int)($_SESSION['admin_id'] ?? 1);  // Admin ID from `admin` table
$unread   = getUnreadCount($conn, $admin_id, 'admin'); // Unread admin notifications

// ── Helper: run a COUNT(*) query and return the integer result ──
function cnt($conn, $sql) {
    $r   = $conn->query($sql);
    $row = $r->fetch_row();
    return (int)$row[0];
}

// ============================================================
// STATISTICS — site-wide counts shown on dashboard cards
// ============================================================
$total    = cnt($conn, "SELECT COUNT(*) FROM items");                       // All items ever submitted
$pending  = cnt($conn, "SELECT COUNT(*) FROM items WHERE status='pending'"); // Awaiting admin review
$approved = cnt($conn, "SELECT COUNT(*) FROM items WHERE status='approved'"); // Live / public
$rejected = cnt($conn, "SELECT COUNT(*) FROM items WHERE status='rejected'"); // Not approved
$users    = cnt($conn, "SELECT COUNT(*) FROM users");                        // Registered user count
$editReqs = cnt($conn, "SELECT COUNT(*) FROM item_edit_requests WHERE status='pending'");   // Pending edit requests
$delReqs  = cnt($conn, "SELECT COUNT(*) FROM item_delete_requests WHERE status='pending'"); // Pending delete requests
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head_admin.php'; // CSS, fonts, Font Awesome (relative paths from /admin/) ?>
    <title>Admin Dashboard | Lost &amp; Found</title>
</head>
<body>

<?php
// Set variables for the admin navbar include
$adminNavTitle  = 'Admin Panel';
$activeAdminNav = 'dashboard'; // Highlights "Dashboard" link as active
include '../includes/admin_navbar.php';
?>

    <div class="container dashboard-shell">

        <!-- Welcome banner with admin's name and today's date -->
        <div class="welcome-banner">
            <h2>Welcome, <?= htmlspecialchars($admin) ?>! 👋</h2>
            <p>Here's your Lost &amp; Found system overview for today, <?= date('l, F j Y') ?></p>
        </div>

        <!-- ── Pending Requests Alert ──────────────────────────────
             Only shown when there are unreviewed edit or delete requests.
             Links directly to manage_requests.php.
             ─────────────────────────────────────────────────────── -->
        <?php if ($editReqs + $delReqs > 0): ?>
            <div class="alert alert-warn dash-alert-mb">
                <i class="fas fa-tasks"></i>
                You have <strong><?= $editReqs ?> edit</strong> and <strong><?= $delReqs ?> deletion</strong> requests awaiting review.
                <a href="manage_requests.php" class="alert-action-link">Review now →</a>
            </div>
        <?php endif; ?>

        <!-- ============================================================
             STATISTICS GRID — 5 cards with site-wide numbers
             ============================================================ -->
        <div class="stats-grid">

            <!-- Total items across all statuses -->
            <div class="stat-card-lg">
                <div class="stat-icon si-total"><i class="fas fa-boxes"></i></div>
                <div class="stat-info"><h3><?= $total ?></h3><p>Total Items</p></div>
            </div>

            <!-- Items waiting for admin to approve or reject -->
            <div class="stat-card-lg">
                <div class="stat-icon si-pending"><i class="fas fa-hourglass-half"></i></div>
                <div class="stat-info"><h3><?= $pending ?></h3><p>Pending Approval</p></div>
            </div>

            <!-- Approved items (visible to the public) -->
            <div class="stat-card-lg">
                <div class="stat-icon si-approved"><i class="fas fa-check-circle"></i></div>
                <div class="stat-info"><h3><?= $approved ?></h3><p>Approved</p></div>
            </div>

            <!-- Rejected items (not shown publicly) -->
            <div class="stat-card-lg">
                <div class="stat-icon si-rejected"><i class="fas fa-times-circle"></i></div>
                <div class="stat-info"><h3><?= $rejected ?></h3><p>Rejected</p></div>
            </div>

            <!-- Total registered users -->
            <div class="stat-card-lg">
                <div class="stat-icon si-users"><i class="fas fa-users"></i></div>
                <div class="stat-info"><h3><?= $users ?></h3><p>Registered Users</p></div>
            </div>

        </div>

        <!-- ============================================================
             QUICK ACTIONS GRID — 4 clickable cards for fast navigation
             ============================================================ -->
        <h2 class="section-title"><i class="fas fa-bolt icon-b2"></i> Quick Actions</h2>
        <div class="actions-grid">

            <!-- Go to pending items in manage_items.php -->
            <a href="manage_items.php?f=pending" class="action-card">
                <div class="action-icon"><i class="fas fa-inbox"></i></div>
                <h3>Pending Items</h3>
                <p><?= $pending ?> item(s) awaiting your review</p>
                <span class="action-go-btn">Review Now →</span>
            </a>

            <!-- Go to edit/delete requests page -->
            <a href="manage_requests.php" class="action-card">
                <div class="action-icon"><i class="fas fa-tasks"></i></div>
                <h3>Requests</h3>
                <p><?= $editReqs + $delReqs ?> edit/delete request(s) pending</p>
                <span class="action-go-btn">View Requests →</span>
            </a>

            <!-- Go to manage users page -->
            <a href="manage_users.php" class="action-card">
                <div class="action-icon"><i class="fas fa-users"></i></div>
                <h3>Manage Users</h3>
                <p><?= $users ?> registered user(s)</p>
                <span class="action-go-btn">Manage →</span>
            </a>

            <!-- Go to activity log page -->
            <a href="activity_log.php" class="action-card">
                <div class="action-icon"><i class="fas fa-history"></i></div>
                <h3>Activity Log</h3>
                <p>Full audit trail</p>
                <span class="action-go-btn">View Logs →</span>
            </a>

        </div>

        <!-- ============================================================
             QUICK LINKS CARD — additional filter shortcuts for items
             ============================================================ -->
        <div class="quick-links-card">
            <h2 class="section-title"><i class="fas fa-link"></i> Quick Links</h2>
            <div class="quick-btn-row">
                <a href="manage_items.php" class="quick-btn"><i class="fas fa-list"></i> All Items</a>
                <a href="manage_items.php?f=approved" class="quick-btn"><i class="fas fa-check"></i> Approved</a>
                <a href="manage_items.php?f=rejected" class="quick-btn"><i class="fas fa-times"></i> Rejected</a>
                <!-- Opens the public browse page in a new tab -->
                <a href="../browse.php" class="quick-btn" target="_blank"><i class="fas fa-eye"></i> Public View</a>
            </div>
        </div>

    </div>

    <footer>&copy; <?= date('Y') ?> Lost &amp; Found — Admin Panel</footer>
    <script src="../js/app.js"></script>
</body>
</html>
