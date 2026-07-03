<?php
include '../includes/admin_auth.php';
require_once '../includes/config.php';
include '../includes/notifications.php';

$admin = $_SESSION['admin'];
$admin_id = (int)($_SESSION['admin_id'] ?? 1);
$unread = getUnreadCount($conn, $admin_id, 'admin');

$er = $conn->prepare('SELECT e.*, i.item_name, i.image AS orig_img, i.description AS orig_description, i.category AS orig_category, i.location AS orig_location, i.found_date AS orig_found_date, i.contact AS orig_contact, u.name AS uname FROM item_edit_requests e JOIN items i ON e.item_id = i.id JOIN users u ON e.user_id = u.id ORDER BY e.created_at DESC');
$er->execute();
$editReqs = $er->get_result()->fetch_all(MYSQLI_ASSOC);
$er->close();

$dr = $conn->prepare('SELECT d.*, i.item_name, i.image AS orig_img, u.name AS uname FROM item_delete_requests d JOIN items i ON d.item_id = i.id JOIN users u ON d.user_id = u.id ORDER BY d.created_at DESC');
$dr->execute();
$delReqs = $dr->get_result()->fetch_all(MYSQLI_ASSOC);
$dr->close();

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

function locDisplay(?string $loc): string {
    $loc = $loc ?? '';
    if (strpos($loc, '|') !== false) {
        $parts = explode('|', $loc, 2);
        return $parts[1] !== '' ? $parts[1] : $loc;
    }
    return $loc;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head_admin.php'; ?>
    <title>Manage Requests | Admin</title>
</head>
<body>
<?php 
$adminNavTitle = 'Manage Requests'; 
$activeAdminNav = 'requests'; 
include '../includes/admin_navbar.php'; 
?>

    <div class="container">
        <?php if ($flash): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i><?= htmlspecialchars($flash) ?></div>
        <?php endif; ?>

        <h2 class="section-heading">
            <i class="fas fa-pencil-alt icon-b1"></i> Edit Requests (<?= count($editReqs) ?>)
        </h2>

        <?php if (!$editReqs): ?>
            <div class="empty-state mb-lg"><i class="fas fa-check"></i><p>No edit requests.</p></div>
        <?php else: ?>
            <div class="admin-grid mb-lg">
                <?php foreach ($editReqs as $r):
                    $st = htmlspecialchars($r['status']);
                ?>
                    <div class="admin-card" data-status="<?= $st ?>">
                        <div class="req-img-strip">
                            <?php $origSrc = !empty($r['orig_img']) ? '../' . htmlspecialchars($r['orig_img']) : 'https://placehold.co/80x60/E8F4FD/0077B6?text=Orig'; ?>
                            <img src="<?= $origSrc ?>" class="req-thumb" onerror="this.src='https://placehold.co/80x60/E8F4FD/0077B6?text=No+Image'">
                            <?php if (!empty($r['new_image'])): ?>
                                <img src="../<?= htmlspecialchars($r['new_image']) ?>" class="req-thumb req-thumb-proposed" onerror="this.style.display='none'">
                            <?php endif; ?>
                            <div class="req-img-label"><strong class="req-img-label-primary">Original</strong> → <strong class="req-img-label-proposed">Proposed</strong></div>
                        </div>
                        <div class="acard-body">
                            <div class="acard-title"><?= htmlspecialchars($r['item_name']) ?> <span class="status-pill status-pill-inline sp-<?= $st ?>"><?= ucfirst($st) ?></span></div>
                            <div class="finder-strip"><i class="fas fa-user"></i><?= htmlspecialchars($r['uname']) ?></div>

                            <div class="req-compare">
                                <div class="req-compare-col">
                                    <div class="req-compare-head">Current</div>
                                    <div class="req-meta-row"><strong>Name:</strong> <?= htmlspecialchars($r['item_name']) ?></div>
                                    <div class="req-meta-row"><strong>Desc:</strong> <?= htmlspecialchars(mb_substr($r['orig_description'] ?? '', 0, 80, 'UTF-8')) ?>…</div>
                                    <div class="req-meta-sm"><strong>Category:</strong> <?= htmlspecialchars($r['orig_category'] ?? '') ?></div>
                                    <div class="req-meta-sm"><strong>Location:</strong> <?= htmlspecialchars(locDisplay($r['orig_location'] ?? '')) ?></div>
                                    <div class="req-meta-sm"><strong>Date:</strong> <?= htmlspecialchars($r['orig_found_date'] ?? '') ?></div>
                                    <div class="req-meta-sm"><strong>Contact:</strong> <?= htmlspecialchars($r['orig_contact'] ?? '') ?></div>
                                </div>
                                <div class="req-compare-col req-compare-proposed">
                                    <div class="req-compare-head">Proposed</div>
                                    <div class="req-meta-row"><strong>Name:</strong> <?= htmlspecialchars($r['new_item_name']) ?></div>
                                    <div class="req-meta-row"><strong>Desc:</strong> <?= htmlspecialchars(mb_substr($r['new_description'], 0, 80, 'UTF-8')) ?>…</div>
                                    <?php if (!empty($r['new_category'])): ?>
                                    <div class="req-meta-sm"><strong>Category:</strong> <?= htmlspecialchars($r['new_category']) ?></div>
                                    <?php endif; ?>
                                    <div class="req-meta-sm"><strong>Location:</strong> <?= htmlspecialchars(locDisplay($r['new_location'] ?? '')) ?></div>
                                    <div class="req-meta-sm"><strong>Date:</strong> <?= htmlspecialchars($r['new_found_date'] ?? '') ?></div>
                                    <div class="req-meta-sm"><strong>Contact:</strong> <?= htmlspecialchars($r['new_contact'] ?? '') ?></div>
                                </div>
                            </div>

                            <div class="acard-meta"><i class="fas fa-clock"></i><?= date('M d Y H:i', strtotime($r['created_at'])) ?></div>

                            <div class="acard-actions">
                                <a href="review_request.php?id=<?= (int)$r['id'] ?>" class="abtn abtn-approve"><i class="fas fa-search-plus"></i> Review Full Request</a>
                                <a href="../item_details.php?id=<?= (int)$r['item_id'] ?>" target="_blank" class="abtn abtn-view"><i class="fas fa-eye"></i> View Live Item</a>
                            </div>

                            <?php if ($r['status'] === 'pending'): ?>
                                <div class="acard-actions">
                                    <button class="abtn abtn-approve" onclick="openModal('appr_edit',<?= $r['id'] ?>,<?= htmlspecialchars(json_encode($r['item_name']), ENT_QUOTES, 'UTF-8') ?>)"><i class="fas fa-check"></i> Approve</button>
                                    <button class="abtn abtn-reject" onclick="openModal('rej_edit',<?= $r['id'] ?>,<?= htmlspecialchars(json_encode($r['item_name']), ENT_QUOTES, 'UTF-8') ?>)"><i class="fas fa-times"></i> Reject</button>
                                    <button class="abtn abtn-delete" onclick="openModal('del_edit_req',<?= $r['id'] ?>,<?= htmlspecialchars(json_encode($r['item_name']), ENT_QUOTES, 'UTF-8') ?>)"><i class="fas fa-trash"></i> Remove</button>
                                </div>
                            <?php else: ?>
                                <div class="acard-actions">
                                    <span class="abtn abtn-disabled"><?= ucfirst($st) ?></span>
                                    <button class="abtn abtn-delete" onclick="openModal('del_edit_req',<?= $r['id'] ?>,<?= htmlspecialchars(json_encode($r['item_name']), ENT_QUOTES, 'UTF-8') ?>)"><i class="fas fa-trash"></i> Remove</button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <h2 class="section-heading">
            <i class="fas fa-trash-alt icon-danger"></i> Deletion Requests (<?= count($delReqs) ?>)
        </h2>

        <?php if (!$delReqs): ?>
            <div class="empty-state"><i class="fas fa-check"></i><p>No deletion requests.</p></div>
        <?php else: ?>
            <div class="admin-grid">
                <?php foreach ($delReqs as $r):
                    $st = htmlspecialchars($r['status']);
                ?>
                    <div class="admin-card" data-status="<?= $st ?>">
                        <?php $delImgSrc = !empty($r['orig_img']) ? '../' . htmlspecialchars($r['orig_img']) : 'https://placehold.co/600x200/E8F4FD/0077B6?text=Item'; ?>
                        <div class="acard-img-wrap">
                            <img class="acard-img" src="<?= $delImgSrc ?>" onerror="this.src='https://placehold.co/600x200/E8F4FD/0077B6?text=No+Image'">
                            <span class="status-pill sp-<?= $st ?>"><?= ucfirst($st) ?></span>
                        </div>
                        <div class="acard-body">
                            <div class="acard-title"><?= htmlspecialchars($r['item_name']) ?></div>
                            <div class="finder-strip"><i class="fas fa-user"></i><?= htmlspecialchars($r['uname']) ?> requested deletion</div>
                            <?php if ($r['reason']): ?><div class="req-reason"><strong>Reason:</strong> <?= htmlspecialchars($r['reason']) ?></div><?php endif; ?>
                            <div class="acard-meta"><i class="fas fa-clock"></i><?= date('M d Y H:i', strtotime($r['created_at'])) ?></div>

                            <?php if ($r['status'] === 'pending'): ?>
                                <div class="acard-actions">
                                    <button class="abtn abtn-approve" onclick="openModal('appr_del',<?= $r['id'] ?>,<?= htmlspecialchars(json_encode($r['item_name']), ENT_QUOTES, 'UTF-8') ?>)"><i class="fas fa-trash"></i> Approve Delete</button>
                                    <button class="abtn abtn-reject" onclick="openModal('rej_del',<?= $r['id'] ?>,<?= htmlspecialchars(json_encode($r['item_name']), ENT_QUOTES, 'UTF-8') ?>)"><i class="fas fa-times"></i> Reject</button>
                                    <button class="abtn abtn-delete" onclick="openModal('del_del_req',<?= $r['id'] ?>,<?= htmlspecialchars(json_encode($r['item_name']), ENT_QUOTES, 'UTF-8') ?>)"><i class="fas fa-trash"></i> Remove</button>
                                </div>
                            <?php else: ?>
                                <div class="acard-actions">
                                    <span class="abtn abtn-disabled"><?= ucfirst($st) ?></span>
                                    <button class="abtn abtn-delete" onclick="openModal('del_del_req',<?= $r['id'] ?>,<?= htmlspecialchars(json_encode($r['item_name']), ENT_QUOTES, 'UTF-8') ?>)"><i class="fas fa-trash"></i> Remove</button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <footer>&copy; <?= date('Y') ?> Admin Panel</footer>

    <div class="modal-bg" id="adminModal">
        <div class="modal-box">
            <i id="micon" class="modal-icon"></i><h3 id="mtitle"></h3><p id="mmsg"></p>
            <form method="POST" id="mform"><?= csrf_field() ?><input type="hidden" name="req_id" id="mid">
                <div class="modal-footer"><button type="button" class="modal-cancel" onclick="closeModal()">Cancel</button><button type="submit" id="mokbtn" class="modal-confirm blue">OK</button></div>
            </form>
        </div>
    </div>

    <script src="../js/app.js"></script>
    <script src="../js/admin.js"></script>
</body>
</html>