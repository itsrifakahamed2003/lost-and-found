<?php
// ============================================================
// FILE: my_items.php
// PURPOSE: Shows the logged-in user's own reported items.
//          Each card shows status (pending/approved/rejected),
//          an Edit button (→ edit_item.php), and a "Request Delete" button.
//          The delete request goes through admin approval before actual deletion.
// ============================================================

include 'includes/auth.php';          // Redirect to login if not logged in
require_once 'includes/config.php';
include 'includes/notifications.php'; // For getUnreadCount()

$user_id     = (int)$_SESSION['user_id'];
$unreadCount = getUnreadCount($conn, $user_id);

// ============================================================
// DATABASE QUERY — fetch this user's items
// Also counts pending edit/delete requests per item so we can
// show a "Pending request" tag if the user already submitted one.
// ============================================================
$stmt = $conn->prepare('
    SELECT i.*,
      (SELECT COUNT(*) FROM item_edit_requests e WHERE e.item_id = i.id AND e.status = "pending") AS has_edit_req,
      (SELECT COUNT(*) FROM item_delete_requests d WHERE d.item_id = i.id AND d.status = "pending") AS has_del_req
    FROM items i
    WHERE i.user_id = ?
    ORDER BY i.id DESC
');
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result(); // Used with fetch_assoc() in the loop below
$stmt->close();

// ── Flash message (e.g. "Item updated successfully") ──────────
// Set by edit_item.php or request_delete.php via $_SESSION['flash']
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']); // Clear it after reading so it only shows once
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include 'includes/head_user.php'; // CSS, fonts, icons ?>
    <title>My Items | Lost &amp; Found</title>
</head>
<body>

    <!-- ============================================================
         USER NAVIGATION BAR
         Active link: My Items
         ============================================================ -->
    <div class="navbar">
        <div class="logo-area">
            <div class="logo-icon"><i class="fas fa-search-location"></i></div>
            <h3>My Items</h3>
        </div>
        <div class="nav-links">
            <a href="index.php"><i class="fas fa-home"></i> Home</a>
            <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="add_item.php"><i class="fas fa-plus-circle"></i> Add Item</a>
            <a href="browse.php"><i class="fas fa-search"></i> Browse</a>
            <a href="my_items.php" class="active"><i class="fas fa-box"></i> My Items</a>
            <a href="notifications.php" class="nb">
                <i class="fas fa-bell"></i> Alerts
                <?php if ($unreadCount > 0): ?>
                    <span class="bc"><?= $unreadCount ?></span>
                <?php endif; ?>
            </a>
            <a href="logout.php" class="logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <div class="container">

        <!-- Flash message (success/info shown once after an action) -->
        <?php if ($flash): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($flash) ?></div>
        <?php endif; ?>

        <div class="page-card">
            <div class="card-header">
                <h2><i class="fas fa-box"></i> My Reported Items</h2>
                <p class="subtitle">Track the status of items you have found and reported</p>
            </div>

            <div class="card-body">

                <!-- ── Empty State ───────────────────────────────────
                     Shown when the user hasn't reported any items yet.
                     ─────────────────────────────────────────────────── -->
                <?php if ($result->num_rows === 0): ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>You haven't reported any items yet.</p>
                        <a href="add_item.php" class="btn btn-primary mt-1">Report Your First Find</a>
                    </div>

                <?php else: ?>

                    <!-- ── Items Grid ─────────────────────────────────
                         One card per item. fetch_assoc() loops row by row.
                         ─────────────────────────────────────────────── -->
                    <div class="items-grid">
                        <?php while ($row = $result->fetch_assoc()):
                            $mainImg = !empty($row['image'])
                                ? htmlspecialchars($row['image'])
                                : 'https://placehold.co/600x400/E8F4FD/0077B6?text=No+Image';
                            $st = $row['status']; // 'pending' | 'approved' | 'rejected'
                        ?>
                            <!-- ── Single Item Card ───────────────── -->
                            <div class="item-card">

                                <!-- Image with status badge overlay -->
                                <div class="card-img-wrap">
                                    <img class="card-img"
                                         src="<?= $mainImg ?>"
                                         alt="<?= htmlspecialchars($row['item_name']) ?>"
                                         onerror="this.src='https://placehold.co/600x400/E8F4FD/0077B6?text=No+Image'">
                                    <!-- Status badge: Pending / Approved / Rejected -->
                                    <div class="img-badge status-<?= $st ?>"><?= ucfirst($st) ?></div>
                                </div>

                                <div class="card-content">

                                    <!-- Item name -->
                                    <div class="item-title"><?= htmlspecialchars($row['item_name']) ?></div>

                                    <!-- Short description preview -->
                                    <div class="item-desc"><?= htmlspecialchars(mb_substr($row['description'], 0, 90, 'UTF-8')) ?>…</div>

                                    <!-- Location -->
                                    <div class="my-item-meta">
                                        <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($row['location']) ?>
                                    </div>

                                    <!-- Warning tag if there's already a pending edit or delete request -->
                                    <?php if ($row['has_edit_req'] > 0 || $row['has_del_req'] > 0): ?>
                                        <div class="pending-tag">Pending request</div>
                                    <?php endif; ?>

                                    <!-- Action buttons: Edit or Request Deletion -->
                                    <div class="my-card-actions">
                                        <!-- Edit button → goes to edit_item.php?id=X -->
                                        <a href="edit_item.php?id=<?= $row['id'] ?>" class="btn-sm btn-card-view">Edit</a>

                                        <!-- Delete request button → opens modal below -->
                                        <button onclick="openDelReqModal(<?= $row['id'] ?>, '<?= htmlspecialchars(addslashes($row['item_name'])) ?>')"
                                                class="btn-sm btn-sm-danger">Request Delete</button>
                                    </div>

                                </div>
                            </div>
                            <!-- ── End Item Card ─────────────────── -->

                        <?php endwhile; ?>
                    </div>

                <?php endif; ?>

            </div>
        </div>
    </div>

    <!-- ============================================================
         DELETE REQUEST MODAL
         Opens when user clicks "Request Delete" on any item card.
         User can optionally enter a reason, then submits to request_delete.php.
         The item is NOT deleted immediately — admin must approve first.
         ============================================================ -->
    <div id="delModal" class="modal-bg" onclick="if(event.target===this)closeDelModal()">
        <div class="modal-box del-modal-box">
            <h3><i class="fas fa-trash-alt"></i> Request Deletion</h3>
            <p>Are you sure you want to request deletion for <strong id="delItemName"></strong>?</p>
            <!-- Optional reason for deletion -->
            <textarea id="delReason" class="del-modal-textarea" placeholder="Reason (optional)"></textarea>
            <div class="modal-actions">
                <button onclick="submitDelRequest()" class="btn btn-danger">Submit Request</button>
                <button onclick="closeDelModal()" class="btn btn-secondary">Cancel</button>
            </div>
        </div>
    </div>

    <!-- ============================================================
         JAVASCRIPT — Delete Request Modal Logic
         openDelReqModal(id, name) — opens the modal for a specific item
         closeDelModal()           — closes the modal
         submitDelRequest()        — dynamically creates and submits a POST form
                                     to request_delete.php with item_id and reason
         ============================================================ -->
    <script>
        let currentDelId = null; // Tracks which item the user wants to delete

        function openDelReqModal(id, name) {
            currentDelId = id;
            document.getElementById('delItemName').textContent = name;
            document.getElementById('delModal').classList.add('active');
        }

        function closeDelModal() {
            document.getElementById('delModal').classList.remove('active');
            currentDelId = null;
        }

        function submitDelRequest() {
            const reason = document.getElementById('delReason').value.trim();
            // Build and submit a hidden form programmatically
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'request_delete.php';
            form.innerHTML = `
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                <input type="hidden" name="item_id" value="${currentDelId}">
                <input type="hidden" name="reason" value="${reason}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    </script>
</body>
</html>
