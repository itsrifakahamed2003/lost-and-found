<?php
// ============================================================
// FILE: admin/manage_items.php
// PURPOSE: Admin page to view, approve, reject, and delete found items.
//          Shows all items from all users with filter buttons
//          (All / Pending / Approved / Rejected) and a search bar.
//          Each card has: View (opens item_details.php), Approve, Reject, Delete.
// ============================================================

include '../includes/admin_auth.php';  // Redirect to login if not admin
require_once '../includes/config.php';
include '../includes/notifications.php'; // For getUnreadCount()

$admin    = $_SESSION['admin'];
$admin_id = (int)($_SESSION['admin_id'] ?? 1);
$unread   = getUnreadCount($conn, $admin_id, 'admin');

// ============================================================
// DATABASE QUERY — fetch ALL items joined with the user's name
// Ordered by newest first (id DESC)
// ============================================================
$stmt = $conn->prepare('SELECT i.*, u.name AS finder FROM items i LEFT JOIN users u ON i.user_id = u.id ORDER BY i.id DESC');
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ── Helper: count items by status in the already-fetched array ──
function cnt2($items, $st) {
    return count(array_filter($items, fn($r) => $r['status'] === $st));
}

// ── Count items per status for display in filter buttons ──────
$total = count($items);
$pend  = cnt2($items, 'pending');
$appr  = cnt2($items, 'approved');
$rej   = cnt2($items, 'rejected');

// ── Flash message set by approve/reject/delete action files ──
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head_admin.php'; ?>
    <title>Manage Items | Admin</title>
</head>
<body>

<?php
$adminNavTitle  = 'Manage Items';
$activeAdminNav = 'items'; // Highlights "Items" in the admin navbar
include '../includes/admin_navbar.php';
?>

    <div class="container">

        <!-- Flash message after approve/reject/delete action -->
        <?php if ($flash): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i><?= htmlspecialchars($flash) ?></div>
        <?php endif; ?>

        <!-- ── Stats Bar — item counts by status ─────────────── -->
        <div class="stats-bar">
            <div class="sbc"><div class="sbn"><?= $total ?></div><div class="sbl">Total</div></div>
            <div class="sbc"><div class="sbn warn"><?= $pend ?></div><div class="sbl">Pending</div></div>
            <div class="sbc"><div class="sbn ok"><?= $appr ?></div><div class="sbl">Approved</div></div>
            <div class="sbc"><div class="sbn danger"><?= $rej ?></div><div class="sbl">Rejected</div></div>
        </div>

        <!-- ── Filter Buttons and Search Bar ─────────────────────
             Filter buttons use data-f attribute to filter cards via JS (admin.js).
             Search filters by item name or finder name in real-time.
             ─────────────────────────────────────────────────────── -->
        <div class="section-header">
            <h2><i class="fas fa-boxes"></i> All Items</h2>
            <div class="filter-btns">
                <button class="fb active" data-f="all">All (<?= $total ?>)</button>
                <button class="fb" data-f="pending">Pending (<?= $pend ?>)</button>
                <button class="fb" data-f="approved">Approved (<?= $appr ?>)</button>
                <button class="fb" data-f="rejected">Rejected (<?= $rej ?>)</button>
            </div>
        </div>
        <div class="search-bar-wrap">
            <i class="fas fa-search search-bar-icon"></i>
            <input type="text" id="itemSearch" class="search-input" placeholder="Search by item name or finder…">
        </div>

        <!-- ============================================================
             ITEMS GRID or EMPTY STATE
             ============================================================ -->
        <?php if (count($items) === 0): ?>
            <div class="empty-state-grid"><i class="fas fa-inbox"></i><p>No items yet.</p></div>

        <?php else: ?>
            <div class="admin-grid">
                <?php foreach ($items as $row):
                    // ── Image: use uploaded image or placeholder ──────
                    $mainImg = !empty($row['image'])
                        ? '../uploads/' . htmlspecialchars(basename($row['image']))
                        : 'https://placehold.co/600x400/E8F4FD/0077B6?text=No+Image';
                    $st = htmlspecialchars($row['status']); // 'pending' | 'approved' | 'rejected'
                ?>
                    <!-- data-status used by JS filter buttons -->
                    <div class="admin-card" data-status="<?= $st ?>">

                        <!-- Item image with status pill overlay -->
                        <div class="acard-img-wrap">
                            <img class="acard-img" src="<?= $mainImg ?>" alt="Item Image"
                                 onerror="this.src='https://placehold.co/600x400/E8F4FD/0077B6?text=No+Image'">
                            <span class="status-pill sp-<?= $st ?>"><?= ucfirst($st) ?></span>
                        </div>

                        <div class="acard-body">
                            <div class="acard-title"><?= htmlspecialchars($row['item_name']) ?></div>
                            <!-- Truncated description (max 100 chars) -->
                            <div class="acard-desc"><?= htmlspecialchars(mb_substr($row['description'], 0, 100, 'UTF-8')) ?></div>
                            <div class="finder-strip"><i class="fas fa-user"></i><?= htmlspecialchars($row['finder'] ?? 'Unknown') ?></div>
                            <div class="acard-meta"><i class="fas fa-calendar-alt"></i><?= !empty($row['found_date']) ? date('M d, Y', strtotime($row['found_date'])) : 'N/A' ?></div>
                            <div class="acard-meta"><i class="fas fa-phone-alt"></i><?= htmlspecialchars($row['contact']) ?></div>

                            <!-- ── Action Buttons ─────────────────────────────────
                                 View     → opens item_details.php in a new tab (for all items including pending)
                                 Approve  → shows modal → POSTs to approve_item.php (pending only)
                                 Reject   → shows modal → POSTs to reject_item.php (pending only)
                                 Delete   → shows modal → POSTs to delete_item.php (any status)
                                 ─────────────────────────────────────────────────── -->
                            <div class="acard-actions">
                                <a href="../item_details.php?id=<?= $row['id'] ?>" class="abtn abtn-view" target="_blank">
                                    <i class="fas fa-eye"></i> View
                                </a>

                                <?php if ($row['status'] === 'pending'): ?>
                                    <!-- Approve button — only for pending items -->
                                    <button class="abtn abtn-approve"
                                            onclick="openModal('approve',<?= $row['id'] ?>,<?= htmlspecialchars(json_encode($row['item_name']), ENT_QUOTES, 'UTF-8') ?>)">
                                        <i class="fas fa-check"></i> Approve
                                    </button>
                                    <!-- Reject button — only for pending items -->
                                    <button class="abtn abtn-reject"
                                            onclick="openModal('reject',<?= $row['id'] ?>,<?= htmlspecialchars(json_encode($row['item_name']), ENT_QUOTES, 'UTF-8') ?>)">
                                        <i class="fas fa-times"></i> Reject
                                    </button>
                                <?php else: ?>
                                    <!-- Show current status as a disabled button if not pending -->
                                    <button class="abtn abtn-disabled" disabled><?= ucfirst($row['status']) ?></button>
                                <?php endif; ?>

                                <!-- Delete button — available for any status -->
                                <button class="abtn abtn-delete"
                                        onclick="openModal('del',<?= $row['id'] ?>,<?= htmlspecialchars(json_encode($row['item_name']), ENT_QUOTES, 'UTF-8') ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>

                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>

    <footer>&copy; <?= date('Y') ?> Admin Panel</footer>

    <!-- ============================================================
         CONFIRMATION MODAL (shared for Approve / Reject / Delete)
         openModal(type, id, name) in admin.js sets:
           - Form action to approve_item.php / reject_item.php / delete_item.php
           - Hidden item_id input to the clicked item's ID
           - Modal title and message text
         ============================================================ -->
    <div class="modal-bg" id="adminModal">
        <div class="modal-box">
            <i id="micon" class="modal-icon"></i>
            <h3 id="mtitle"></h3>
            <p id="mmsg"></p>
            <form method="POST" id="mform">
                <?= csrf_field() // CSRF token required by action files ?>
                <input type="hidden" name="item_id" id="mid">
                <div class="modal-footer">
                    <button type="button" class="modal-cancel" onclick="closeModal()">Cancel</button>
                    <button type="submit" id="mokbtn" class="modal-confirm blue">OK</button>
                </div>
            </form>
        </div>
    </div>

    <script src="../js/app.js"></script>
    <script src="../js/admin.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {

            // ── Apply URL filter on page load ──────────────────────
            // e.g. manage_items.php?f=pending will auto-click the Pending button
            var f = new URLSearchParams(window.location.search).get('f');
            if (f) {
                var btn = document.querySelector('.fb[data-f="' + f + '"]');
                if (btn) btn.click();
            }

            // ── Real-time search — filters cards as user types ─────
            var searchInput = document.getElementById('itemSearch');
            if (searchInput) {
                searchInput.addEventListener('input', function () {
                    var q = this.value.toLowerCase().trim();
                    document.querySelectorAll('.admin-card').forEach(function (card) {
                        var title  = (card.querySelector('.acard-title')  || {}).textContent || '';
                        var finder = (card.querySelector('.finder-strip') || {}).textContent || '';
                        var match  = (title + ' ' + finder).toLowerCase().indexOf(q) !== -1;
                        card.style.display = (!q || match) ? '' : 'none';
                    });
                });
            }

        });
    </script>
</body>
</html>
