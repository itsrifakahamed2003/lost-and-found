<?php
// ============================================================
// FILE: item_details.php
// PURPOSE: Full detail view for a single found item.
//          Accessible to anyone — but non-approved items are only
//          visible to admins (guests/users are redirected to browse.php).
//
// URL format: item_details.php?id=X  (where X is the item's database ID)
//
// Smart navbar: shows ADMIN navbar if admin is logged in,
//               shows USER navbar otherwise.
//
// Smart back button: "Back to Items" (admin) or "Back to Browse" (user/guest)
// ============================================================

require_once 'includes/config.php';
include 'includes/notifications.php'; // For getUnreadCount()

// ── User session info (0/null if not logged in — guests can view too) ──
$user_id     = (int)($_SESSION['user_id'] ?? 0);
$unreadCount = $user_id ? getUnreadCount($conn, $user_id) : 0;

// ── Variables for the user navbar include ─────────────────────
$navTitle  = 'Item Details';
$activeNav = 'browse'; // Highlights 'Browse' as the closest nav link

// ── Get item ID from URL ───────────────────────────────────────
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: browse.php');
    exit();
}

// ============================================================
// DATABASE QUERY — fetch the item and the finder's name
// ============================================================
$stmt = $conn->prepare('SELECT i.*, u.name AS finder_name FROM items i LEFT JOIN users u ON i.user_id = u.id WHERE i.id = ? LIMIT 1');
$stmt->bind_param('i', $id);
$stmt->execute();
$item = $stmt->get_result()->fetch_assoc();
$stmt->close();

// ── Access control ─────────────────────────────────────────────
// If the item doesn't exist OR it's not approved AND the viewer is not an admin → redirect
if (!$item || ($item['status'] !== STATUS_APPROVED && !isset($_SESSION['admin']))) {
    header('Location: browse.php');
    exit();
}

// ============================================================
// PARSE LOCATION STRING
// Location is stored as "lat,lng|Human readable text"
// Split it to get coordinates for the map, and a readable label.
// ============================================================
$locRaw  = $item['location'];
$locText = $locRaw; // Default: use the raw string as display text
$locLat  = null;
$locLng  = null;

if (strpos($locRaw, '|') !== false) {
    $parts  = explode('|', $locRaw, 2);
    $coords = explode(',', $parts[0]);
    if (count($coords) === 2 && is_numeric($coords[0])) {
        $locLat  = (float)$coords[0];
        $locLng  = (float)$coords[1];
        $locText = $parts[1]; // Human-readable part after the pipe
    }
}

// ── Image and finder name ──────────────────────────────────────
$mainImg = !empty($item['image'])
    ? htmlspecialchars($item['image'])
    : 'https://placehold.co/600x400/E8F4FD/0077B6?text=No+Image';
$fndr = htmlspecialchars($item['finder_name'] ?? 'Anonymous');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include 'includes/head_user.php'; // CSS, fonts, icons ?>
    <?php include 'includes/map_head.php';  // Google Maps + Leaflet for embedded map ?>
    <title><?= htmlspecialchars($item['item_name']) ?> | Lost &amp; Found</title>
</head>
<body>

    <!-- ============================================================
         SMART NAVBAR
         Shows the admin navbar if an admin is viewing,
         otherwise shows the regular user navbar.
         ============================================================ -->
    <?php if (isset($_SESSION['admin'])): ?>
        <?php
        // Admin navbar variables
        $adminNavTitle  = 'Item Details';
        $activeAdminNav = 'items'; // Keeps "Items" highlighted since admin came from there
        $unread = isset($conn) ? getUnreadCount($conn, (int)($_SESSION['admin_id'] ?? 1), 'admin') : 0;
        include 'includes/admin_navbar.php';
        ?>
    <?php else: ?>
        <?php include 'includes/navbar.php'; // Regular user navbar ?>
    <?php endif; ?>

    <div class="container-sm">

        <!-- ── SMART BACK BUTTON ──────────────────────────────────
             Admin: "Back to Items" → goes to admin/manage_items.php
             User/Guest: "Back to Browse" → goes to browse.php
             ─────────────────────────────────────────────────────── -->
        <?php if (isset($_SESSION['admin'])): ?>
            <a href="<?= BASE_URL ?>/admin/manage_items.php" class="detail-back-link">
                <i class="fas fa-arrow-left"></i> Back to Items
            </a>
        <?php else: ?>
            <a href="browse.php" class="detail-back-link">
                <i class="fas fa-arrow-left"></i> Back to Browse
            </a>
        <?php endif; ?>

        <!-- ============================================================
             ITEM DETAIL CARD — two-column layout
             Left column:  main image, thumbnail strip, map
             Right column: title, status, description, location, info grid, contact
             ============================================================ -->
        <div class="detail-card">

            <!-- ── LEFT COLUMN — Images and Map ────────────────── -->
            <div class="detail-img-section">

                <!-- Main large image -->
                <img id="mainImg"
                     src="<?= $mainImg ?>"
                     class="detail-main-img"
                     alt="<?= htmlspecialchars($item['item_name']) ?>">

                <!-- Thumbnail strip — only shown if item has 2nd or 3rd photo -->
                <?php if (!empty($item['image2']) || !empty($item['image3'])): ?>
                    <div class="detail-thumbs">
                        <!-- Clicking a thumbnail swaps the main image via switchDetail() JS -->
                        <img src="<?= $mainImg ?>" class="active"
                             onclick="switchDetail(this, '<?= $mainImg ?>')" alt="Photo 1">
                        <?php if (!empty($item['image2'])): ?>
                            <img src="<?= htmlspecialchars($item['image2']) ?>"
                                 onclick="switchDetail(this, '<?= htmlspecialchars($item['image2']) ?>')" alt="Photo 2">
                        <?php endif; ?>
                        <?php if (!empty($item['image3'])): ?>
                            <img src="<?= htmlspecialchars($item['image3']) ?>"
                                 onclick="switchDetail(this, '<?= htmlspecialchars($item['image3']) ?>')" alt="Photo 3">
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Embedded map — only shown if coordinates were parsed from location -->
                <?php if ($locLat !== null): ?>
                    <div class="detail-section-label">
                        <i class="fas fa-map-marker-alt"></i> Location on Map
                    </div>
                    <!-- Map container — initialized by initReadOnlyMap() in the JS below -->
                    <div id="itemMap" style="height:280px"></div>
                <?php endif; ?>

            </div>

            <!-- ── RIGHT COLUMN — Text Details ─────────────────── -->
            <div>

                <!-- Item name as the page heading -->
                <h1 class="detail-title"><?= htmlspecialchars($item['item_name']) ?></h1>

                <!-- Status badge + category label side by side -->
                <div class="detail-status-row">
                    <span class="status-badge status-<?= $item['status'] ?>"><?= ucfirst($item['status']) ?></span>
                    <span class="detail-cat-label"><?= htmlspecialchars($item['category'] ?? 'General') ?></span>
                </div>

                <!-- Admin-only notice when viewing a non-approved item -->
                <?php if ($item['status'] !== STATUS_APPROVED && isset($_SESSION['admin'])): ?>
                    <div class="admin-notice">
                        <strong>Admin View:</strong> This item is <strong><?= ucfirst($item['status']) ?></strong> and not visible to the public.
                    </div>
                <?php endif; ?>

                <!-- Full description -->
                <div class="detail-section-block">
                    <div class="detail-section-label"><i class="fas fa-align-left"></i> Description</div>
                    <p class="detail-desc"><?= nl2br(htmlspecialchars($item['description'])) ?></p>
                </div>

                <!-- Location — clickable link to Google Maps -->
                <div class="detail-section-block">
                    <div class="detail-section-label"><i class="fas fa-map-marker-alt"></i> Location</div>
                    <?php
                        // Build Google Maps URL — use coords if available, else search by text
                        if ($locLat !== null) {
                            $gmapsUrl = 'https://www.google.com/maps?q=' . $locLat . ',' . $locLng;
                        } else {
                            $gmapsUrl = 'https://www.google.com/maps/search/' . rawurlencode($locText);
                        }
                    ?>
                    <a href="<?= htmlspecialchars($gmapsUrl) ?>" target="_blank" rel="noopener noreferrer" class="loc-gmaps-link">
                        <i class="fas fa-map-marker-alt"></i>
                        <?= htmlspecialchars($locText) ?>
                        <i class="fas fa-external-link-alt loc-ext-icon"></i>
                    </a>
                </div>

                <!-- Info grid: Date Found, Reported By, Posted On -->
                <div class="detail-info-grid">
                    <div>
                        <strong>Date Found</strong>
                        <?= !empty($item['found_date']) ? date('F d, Y', strtotime($item['found_date'])) : 'N/A' ?>
                    </div>
                    <div>
                        <strong>Reported By</strong>
                        <?= $fndr ?>
                    </div>
                    <div>
                        <strong>Posted On</strong>
                        <?= date('M d, Y', strtotime($item['created_at'])) ?>
                    </div>
                </div>

                <!-- Call button — tapping on mobile will dial the finder's number -->
                <a href="tel:<?= htmlspecialchars($item['contact']) ?>" class="call-btn">
                    <i class="fas fa-phone-alt"></i> Call <?= htmlspecialchars($item['contact']) ?>
                </a>

            </div>
            <!-- ── End right column ─────────────────────────────── -->

        </div>
    </div>

    <script src="js/app.js"></script>
    <script src="js/realtime.js"></script>
    <?php include 'includes/map_assets.php'; // Map popup and helper functions ?>
    <script src="js/map.js?v=4"></script>

    <script>
        // ── Thumbnail image switcher ───────────────────────────────
        // Called onclick of each thumbnail in .detail-thumbs
        // Updates the main large image and highlights the active thumbnail
        function switchDetail(el, src) {
            document.getElementById('mainImg').src = src;
            document.querySelectorAll('.detail-thumbs img').forEach(i => i.classList.remove('active'));
            el.classList.add('active');
        }

        <?php if ($locLat !== null): ?>
            // ── Initialize the embedded read-only map ──────────────
            // Uses Leaflet.js (loaded via map_head.php and map_assets.php)
            // initReadOnlyMap is defined in js/map.js
            document.addEventListener('DOMContentLoaded', function() {
                if (typeof initReadOnlyMap === 'function') {
                    initReadOnlyMap(
                        'itemMap',                                                                // HTML element ID
                        <?= $locLat ?>,                                                          // Latitude
                        <?= $locLng ?>,                                                          // Longitude
                        <?= json_encode($locText, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, // Popup label
                        <?= json_encode($item['item_name'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?> // Marker title
                    );
                }
            });
        <?php endif; ?>
    </script>
</body>
</html>
