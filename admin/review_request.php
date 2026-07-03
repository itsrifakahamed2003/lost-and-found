<?php
include '../includes/admin_auth.php';
require_once '../includes/config.php';
include '../includes/notifications.php';

$admin    = $_SESSION['admin'];
$admin_id = (int)($_SESSION['admin_id'] ?? 1);
$unread   = getUnreadCount($conn, $admin_id, 'admin');

$req_id = (int)($_GET['id'] ?? 0);
if ($req_id <= 0) {
    header('Location: manage_requests.php');
    exit();
}

$s = $conn->prepare(
    'SELECT e.*,
            i.item_name  AS orig_name,
            i.image      AS orig_img,
            i.image2     AS orig_img2,
            i.image3     AS orig_img3,
            i.description AS orig_description,
            i.category   AS orig_category,
            i.location   AS orig_location,
            i.found_date AS orig_found_date,
            i.contact    AS orig_contact,
            u.name       AS uname
     FROM item_edit_requests e
     JOIN items i ON e.item_id = i.id
     JOIN users u ON e.user_id = u.id
     WHERE e.id = ? LIMIT 1'
);
$s->bind_param('i', $req_id);
$s->execute();
$r = $s->get_result()->fetch_assoc();
$s->close();

if (!$r) {
    $_SESSION['flash'] = 'Request not found.';
    header('Location: manage_requests.php');
    exit();
}

$st = $r['status'];

/* Split "lat,lng|Label" into a readable name */
function locDisplay(?string $loc): string {
    $loc = $loc ?? '';
    if (strpos($loc, '|') !== false) {
        $parts = explode('|', $loc, 2);
        return $parts[1] !== '' ? $parts[1] : $loc;
    }
    return $loc;
}

/* Build a web path for an uploaded image (normalise Windows backslashes) */
function imgUrl(?string $p): ?string {
    if (empty($p)) return null;
    return '../' . str_replace('\\', '/', $p);
}

/* One field row: shows the current value and the proposed value, highlighting changes */
function fieldRow(string $label, ?string $current, ?string $proposed): string {
    $current  = trim((string)$current);
    $proposed = trim((string)$proposed);
    $changed  = ($current !== $proposed);
    $cls      = $changed ? ' rr-changed' : '';
    return '<div class="rr-row' . $cls . '">'
        . '<div class="rr-label">' . htmlspecialchars($label)
        . ($changed ? ' <span class="rr-badge">changed</span>' : '') . '</div>'
        . '<div class="rr-current">' . ($current !== '' ? htmlspecialchars($current) : '<em>—</em>') . '</div>'
        . '<div class="rr-proposed">' . ($proposed !== '' ? htmlspecialchars($proposed) : '<em>—</em>') . '</div>'
        . '</div>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head_admin.php'; ?>
    <title>Review Edit Request | Admin</title>
</head>
<body>
<?php
$adminNavTitle  = 'Review Request';
$activeAdminNav = 'requests';
include '../includes/admin_navbar.php';
?>

<div class="container">
    <div class="rr-topbar">
        <a href="manage_requests.php" class="abtn abtn-view"><i class="fas fa-arrow-left"></i> Back to Requests</a>
        <span class="status-pill status-pill-inline sp-<?= htmlspecialchars($st) ?>"><?= ucfirst(htmlspecialchars($st)) ?></span>
    </div>

    <h2 class="section-heading">
        <i class="fas fa-pencil-alt icon-b1"></i> Edit Request for &ldquo;<?= htmlspecialchars($r['orig_name']) ?>&rdquo;
    </h2>
    <p class="rr-submitter">
        <i class="fas fa-user"></i> Requested by <strong><?= htmlspecialchars($r['uname']) ?></strong>
        &nbsp;·&nbsp; <i class="fas fa-clock"></i> <?= date('M d, Y H:i', strtotime($r['created_at'])) ?>
    </p>

    <!-- ── Field comparison ─────────────────────────────── -->
    <div class="rr-panel">
        <div class="rr-row rr-head">
            <div class="rr-label">Field</div>
            <div class="rr-current">Current (live)</div>
            <div class="rr-proposed">Proposed (requested)</div>
        </div>
        <?= fieldRow('Item Name',   $r['orig_name'],                     $r['new_item_name']) ?>
        <?= fieldRow('Description', $r['orig_description'],              $r['new_description']) ?>
        <?= fieldRow('Category',    $r['orig_category'],                 $r['new_category']) ?>
        <?= fieldRow('Location',    locDisplay($r['orig_location']),     locDisplay($r['new_location'])) ?>
        <?= fieldRow('Date Found',  $r['orig_found_date'],               $r['new_found_date']) ?>
        <?= fieldRow('Contact',     $r['orig_contact'],                  $r['new_contact']) ?>
    </div>

    <!-- ── Image comparison ─────────────────────────────── -->
    <h3 class="rr-subhead"><i class="fas fa-images icon-b1"></i> Photos</h3>
    <div class="rr-img-grid">
        <?php
        $slots = [
            ['Primary Photo', $r['orig_img'],  $r['new_image']],
            ['Photo 2',       $r['orig_img2'], $r['new_image2']],
            ['Photo 3',       $r['orig_img3'], $r['new_image3']],
        ];
        foreach ($slots as [$slotLabel, $origP, $newP]):
            $origUrl = imgUrl($origP);
            $newUrl  = imgUrl($newP);
            if (!$origUrl && !$newUrl) continue;
            $imgChanged = (trim((string)$origP) !== trim((string)$newP)) && $newUrl;
        ?>
            <div class="rr-img-slot">
                <div class="rr-img-slot-label"><?= htmlspecialchars($slotLabel) ?>
                    <?php if ($imgChanged): ?><span class="rr-badge">changed</span><?php endif; ?>
                </div>
                <div class="rr-img-pair">
                    <div class="rr-img-box">
                        <div class="rr-img-cap">Current</div>
                        <?php if ($origUrl): ?>
                            <a href="<?= htmlspecialchars($origUrl) ?>" target="_blank" rel="noopener">
                                <img src="<?= htmlspecialchars($origUrl) ?>" alt="Current <?= htmlspecialchars($slotLabel) ?>"
                                     onerror="this.parentNode.parentNode.innerHTML='<div class=\'rr-img-none\'>Image unavailable</div>'">
                            </a>
                        <?php else: ?>
                            <div class="rr-img-none">No image</div>
                        <?php endif; ?>
                    </div>
                    <div class="rr-img-box rr-img-box-proposed">
                        <div class="rr-img-cap">Proposed</div>
                        <?php if ($newUrl): ?>
                            <a href="<?= htmlspecialchars($newUrl) ?>" target="_blank" rel="noopener">
                                <img src="<?= htmlspecialchars($newUrl) ?>" alt="Proposed <?= htmlspecialchars($slotLabel) ?>"
                                     onerror="this.parentNode.parentNode.innerHTML='<div class=\'rr-img-none\'>Image unavailable</div>'">
                            </a>
                        <?php else: ?>
                            <div class="rr-img-none">No change</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- ── Actions ──────────────────────────────────────── -->
    <div class="rr-actions">
        <a href="../item_details.php?id=<?= (int)$r['item_id'] ?>" target="_blank" class="abtn abtn-view">
            <i class="fas fa-eye"></i> View Live Item
        </a>
        <?php if ($st === 'pending'): ?>
            <form method="POST" action="approve_edit.php" onsubmit="return confirm('Approve this edit and apply it to the live item?');">
                <?= csrf_field() ?>
                <input type="hidden" name="req_id" value="<?= (int)$r['id'] ?>">
                <button type="submit" class="abtn abtn-approve"><i class="fas fa-check"></i> Approve &amp; Apply</button>
            </form>
            <form method="POST" action="reject_edit.php" onsubmit="return confirm('Reject this edit request?');">
                <?= csrf_field() ?>
                <input type="hidden" name="req_id" value="<?= (int)$r['id'] ?>">
                <button type="submit" class="abtn abtn-reject"><i class="fas fa-times"></i> Reject</button>
            </form>
        <?php else: ?>
            <span class="abtn abtn-disabled">Already <?= ucfirst(htmlspecialchars($st)) ?></span>
        <?php endif; ?>
    </div>
</div>

<footer>&copy; <?= date('Y') ?> Admin Panel</footer>
</body>
</html>
