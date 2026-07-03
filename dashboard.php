<?php
// ============================================================
// FILE: dashboard.php
// PURPOSE: User dashboard — shown right after login.
//          Displays the user's item statistics and quick action buttons.
//          Requires the user to be logged in (auth.php redirects if not).
// ============================================================

include 'includes/auth.php';       // Redirect to login if not logged in
require_once 'includes/config.php';
include 'includes/notifications.php'; // For getUnreadCount()

// ── Logged-in user info (set by auth.php / login.php) ──────
$user_id   = (int)$_SESSION['user_id'];
$user_name = htmlspecialchars($_SESSION['user_name'] ?? 'Friend', ENT_QUOTES, 'UTF-8');
$unreadCount = getUnreadCount($conn, $user_id); // Number of unread notifications

// ── Stat: Total items this user has reported ───────────────
$s = $conn->prepare('SELECT COUNT(*) FROM items WHERE user_id=?');
$s->bind_param('i', $user_id);
$s->execute();
$s->bind_result($myItems);
$s->fetch();
$s->close();

// ── Stat: How many of this user's items are approved ───────
$ap = STATUS_APPROVED;
$s2 = $conn->prepare('SELECT COUNT(*) FROM items WHERE user_id=? AND status=?');
$s2->bind_param('is', $user_id, $ap);
$s2->execute();
$s2->bind_result($myApproved);
$s2->fetch();
$s2->close();

// ── Stat: How many of this user's items are still pending ──
$s3 = $conn->prepare('SELECT COUNT(*) FROM items WHERE user_id=? AND status=?');
$pend = STATUS_PENDING;
$s3->bind_param('is', $user_id, $pend);
$s3->execute();
$s3->bind_result($myPending);
$s3->fetch();
$s3->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include 'includes/head_user.php'; // CSS, fonts, icons ?>
    <title>Dashboard | Lost &amp; Found</title>
</head>
<body>

    <!-- ============================================================
         USER NAVIGATION BAR
         Active link: Dashboard
         Shows notification bell with unread count badge.
         ============================================================ -->
    <div class="navbar">
        <div class="logo-area">
            <div class="logo-icon"><i class="fas fa-search-location"></i></div>
            <h3>Lost &amp; Found Portal</h3>
        </div>
        <div class="nav-links">
            <a href="index.php"><i class="fas fa-home"></i> Home</a>
            <a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="add_item.php"><i class="fas fa-plus-circle"></i> Add Item</a>
            <a href="browse.php"><i class="fas fa-search"></i> Browse</a>
            <a href="my_items.php"><i class="fas fa-box"></i> My Items</a>
            <a href="notifications.php" class="nb">
                <i class="fas fa-bell"></i> Alerts
                <?php if ($unreadCount > 0): ?>
                    <!-- Red badge showing number of unread notifications -->
                    <span class="bc"><?= $unreadCount ?></span>
                <?php endif; ?>
            </a>
            <a href="logout.php" class="logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <div class="container">
        <div class="page-card">

            <!-- Card header -->
            <div class="card-header">
                <h2><i class="fas fa-tachometer-alt"></i> Your Dashboard</h2>
                <p class="subtitle">Return what's lost, spread kindness in your community</p>
            </div>

            <div class="card-body">

                <!-- Welcome message with the user's name -->
                <div class="welcome-strip">
                    <i class="fas fa-hand-peace"></i>
                    <span>Hey <strong><?= $user_name ?></strong>! Every found item you report makes someone's day better.</span>
                </div>

                <!-- ── Statistics Row ──────────────────────────────────
                     Shows 4 stat cards: total listings, approved, pending, platform status.
                     Numbers are fetched from the database above.
                     ─────────────────────────────────────────────────── -->
                <div class="stats-row">
                    <div class="stat-card">
                        <div class="stat-num"><?= $myItems ?></div>
                        <div class="stat-lbl">My Listings</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-num"><?= $myApproved ?></div>
                        <div class="stat-lbl">Approved</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-num"><?= $myPending ?></div>
                        <div class="stat-lbl">Pending</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-num">24/7</div>
                        <div class="stat-lbl">Platform Active</div>
                    </div>
                </div>

                <!-- ── Quick Action Buttons ────────────────────────────
                     Primary button: go to add_item.php to report a find
                     Secondary button: go to my_items.php to manage existing items
                     ─────────────────────────────────────────────────── -->
                <div class="dash-actions">
                    <a href="add_item.php" class="btn btn-primary">
                        <i class="fas fa-plus-circle"></i> Report a Found Item
                    </a>
                    <a href="my_items.php" class="btn btn-secondary">
                        <i class="fas fa-box"></i> Manage My Items
                    </a>
                </div>

                <!-- ── Tips Section ────────────────────────────────────
                     Simple list of usage tips for the user.
                     ─────────────────────────────────────────────────── -->
                <div class="dash-tips">
                    <h3>Quick Tips</h3>
                    <ul>
                        <li>Upload clear photos and accurate location for faster matching.</li>
                        <li>You will be notified when an admin approves or rejects your listing.</li>
                        <li>Keep your contact number up to date in your profile (coming soon).</li>
                    </ul>
                </div>

            </div>
        </div>
    </div>
</body>
</html>
