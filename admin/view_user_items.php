<?php
// ============================================================
// FILE: admin/view_user_items.php
// PURPOSE: Shows all items submitted by a specific user.
//          Reached by clicking "View Items" on manage_users.php.
//          URL format: view_user_items.php?user_id=X
//          Admin can approve or reject pending items directly from here.
// ============================================================

include '../includes/admin_auth.php';  // Redirect to login if not admin
require_once '../includes/config.php';
include '../includes/notifications.php'; // For getUnreadCount()

$admin    = $_SESSION['admin'];
$admin_id = (int)($_SESSION['admin_id'] ?? 1);
$unread   = getUnreadCount($conn, $admin_id, 'admin');

// ── Get user_id from the URL query string ─────────────────────
$user_id = (int)($_GET['user_id'] ?? 0);
if (!$user_id) {
    // No user_id provided — go back to users list
    header('Location: ' . BASE_URL . '/admin/manage_users.php');
    exit;
}

// ============================================================
// FETCH THE USER'S PROFILE
// ============================================================
$uStmt = $conn->prepare('SELECT id, name, email, is_banned, created_at FROM users WHERE id = ?');
$uStmt->bind_param('i', $user_id);
$uStmt->execute();
$userRow = $uStmt->get_result()->fetch_assoc();
$uStmt->close();

// If user doesn't exist, go back to users list
if (!$userRow) {
    header('Location: ' . BASE_URL . '/admin/manage_users.php');
    exit;
}

// ============================================================
// FETCH ALL ITEMS SUBMITTED BY THIS USER
// ============================================================
$iStmt = $conn->prepare('SELECT * FROM items WHERE user_id = ? ORDER BY id DESC');
$iStmt->bind_param('i', $user_id);
$iStmt->execute();
$items = $iStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$iStmt->close();

// ── Count items per status for the stats bar ──────────────────
function cnt3($items, $st) {
    return count(array_filter($items, fn($r) => $r['status'] === $st));
}
$total = count($items);
$pend  = cnt3($items, 'pending');
$appr  = cnt3($items, 'approved');
$rej   = cnt3($items, 'rejected');

// ── Flash message after approve/reject action ─────────────────
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head_admin.php'; ?>
    <title>Items by <?= htmlspecialchars($userRow['name']) ?> | Admin</title>
</head>
<body>

<?php
$adminNavTitle  = 'User Items';
$activeAdminNav = 'users'; // Keeps "Users" highlighted since we came from manage_users.php
include '../includes/admin_navbar.php';
?>

<div class="container">

    <!-- Flash message after approve/reject action -->
    <?php if ($flash): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i><?= htmlspecialchars($flash) ?></div>
    <?php endif; ?>

    <!-- ── Page Header — user info + back button ─────────────── -->
    <div class="section-header">
        <div>
            <!-- Back button — returns to the users list -->
            <a href="<?= BASE_URL ?>/admin/manage_users.php" class="abtn abtn-view" style="display:inline-flex;margin-bottom:0.5rem;">
                <i class="fas fa-arrow-left"></i> Back to Users
            </a>
            <h2><i class="fas fa-user"></i> Items by <?= htmlspecialchars($userRow['name']) ?></h2>
            <!-- User email and account status -->
            <div class="acard-desc">
                <?= htmlspecialchars($userRow['email']) ?> &mdash;
                <span class="<?= $userRow['is_banned'] ? 'status-banned' : 'status-active' ?>">
                    <?= $userRow['is_banned'] ? 'Banned' : 'Active' ?>
                </span>
            </div>
        </div>
    </div>

    <!-- ── Stats Bar — this user's item counts by status ─────── -->
    <div class="stats-bar">
        <div class="sbc"><div class="sbn"><?= $total ?></div><div class="sbl">Total</div></div>
        <div class="sbc"><div class="sbn warn"><?= $pend ?></div><div class="sbl">Pending</div></div>
        <div class="sbc"><div class="sbn ok"><?= $appr ?></div><div class="sbl">Approved</div></div>
        <div class="sbc"><div class="sbn danger"><?= $rej ?></div><div class="sbl">Rejected</div></div>
    </div>

    <!-- ============================================================
         ITEMS GRID or EMPTY STATE
         ============================================================ -->
    <?php if ($total === 0): ?>
        <div class="empty-state-grid"><i class="fas fa-inbox"></i><p>This user has no items yet.</p></div>

    <?php else: ?>

        <!-- Filter buttons — JS filters cards by data-status attribute -->
        <div class="filter-btns" style="margin-bottom:1rem;">
            <button class="fb active" data-f="all">All (<?= $total ?>)</button>
            <button class="fb" data-f="pending">Pending (<?= $pend ?>)</button>
            <button class="fb" data-f="approved">Approved (<?= $appr ?>)</button>
            <button class="fb" data-f="rejected">Rejected (<?= $rej ?>)</button>
        </div>

        <div class="admin-grid">
            <?php foreach ($items as $row):
                // ── Image: uploaded file or placeholder ───────────
                $mainImg = !empty($row['image'])
                    ? '../uploads/' . htmlspecialchars(basename($row['image']))
                    : 'https://placehold.co/600x400/E8F4FD/0077B6?text=No+Image';
                $st = htmlspecialchars($row['status']); // 'pending' | 'approved' | 'rejected'
            ?>
                <!-- data-status used by JS filter buttons -->
                <div class="admin-card" data-status="<?= $st ?>">

                    <!-- Item image with status pill -->
                    <div class="acard-img-wrap">
                        <img class="acard-img" src="<?= $mainImg ?>" alt="Item Image"
                             onerror="this.src='https://placehold.co/600x400/E8F4FD/0077B6?text=No+Image'">
                        <span class="status-pill sp-<?= $st ?>"><?= ucfirst($st) ?></span>
                    </div>

                    <div class="acard-body">
                        <div class="acard-title"><?= htmlspecialchars($row['item_name']) ?></div>
                        <div class="acard-desc"><?= htmlspecialchars(mb_substr($row['description'], 0, 100, 'UTF-8')) ?></div>
                        <div class="acard-meta"><i class="fas fa-calendar-alt"></i><?= !empty($row['found_date']) ? date('M d, Y', strtotime($row['found_date'])) : 'N/A' ?></div>
                        <div class="acard-meta"><i class="fas fa-phone-alt"></i><?= htmlspecialchars($row['contact']) ?></div>

                        <!-- ── Action Buttons ─────────────────────────────────
                             View     → opens item_details.php in a new tab (admin sees all statuses)
                             Approve  → inline form POSTs to approve_item.php (pending only)
                             Reject   → inline form POSTs to reject_item.php (pending only)
                             After action, admin is redirected to manage_items.php
                             ─────────────────────────────────────────────────── -->
                        <div class="acard-actions">

                            <!-- View item details in a new tab -->
                            <a href="<?= BASE_URL ?>/item_details.php?id=<?= $row['id'] ?>" class="abtn abtn-view" target="_blank">
                                <i class="fas fa-eye"></i> View
                            </a>

                            <?php if ($row['status'] === 'pending'): ?>
                                <!-- Approve form — POSTs item_id to approve_item.php -->
                                <form method="POST" action="<?= BASE_URL ?>/admin/approve_item.php" style="display:inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="item_id" value="<?= $row['id'] ?>">
                                    <button type="submit" class="abtn abtn-approve">
                                        <i class="fas fa-check"></i> Approve
                                    </button>
                                </form>
                                <!-- Reject form — POSTs item_id to reject_item.php -->
                                <form method="POST" action="<?= BASE_URL ?>/admin/reject_item.php" style="display:inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="item_id" value="<?= $row['id'] ?>">
                                    <button type="submit" class="abtn abtn-reject">
                                        <i class="fas fa-times"></i> Reject
                                    </button>
                                </form>
                            <?php else: ?>
                                <!-- Non-pending: show status as a disabled button -->
                                <button class="abtn abtn-disabled" disabled><?= ucfirst($row['status']) ?></button>
                            <?php endif; ?>

                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    <?php endif; ?>

</div>

<footer>&copy; <?= date('Y') ?> Admin Panel</footer>

<script src="../js/app.js"></script>
<script src="../js/admin.js"></script>
<script>
// ── Filter Buttons — show/hide cards by data-status ────────────
document.addEventListener('DOMContentLoaded', function () {
    var btns  = document.querySelectorAll('.fb');
    var cards = document.querySelectorAll('.admin-card');

    btns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            // Remove 'active' from all buttons, add to clicked one
            btns.forEach(function (b) { b.classList.remove('active'); });
            btn.classList.add('active');

            var f = btn.getAttribute('data-f');
            // Show all cards for "all", or only matching status cards
            cards.forEach(function (card) {
                card.style.display = (f === 'all' || card.getAttribute('data-status') === f) ? '' : 'none';
            });
        });
    });
});
</script>
</body>
</html>
