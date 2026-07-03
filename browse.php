<?php
// ============================================================
// FILE: browse.php
// PURPOSE: Public browse page — shows all APPROVED found items.
//          Accessible to anyone (logged in or not).
//          Supports search by item name and filter by category.
//          Each item card has a "View" button (→ item_details.php)
//          and a "Contact" button (calls the finder directly).
// ============================================================

require_once 'includes/config.php';
include 'includes/notifications.php'; // For getUnreadCount()

// ── User session info (0 if not logged in — that's fine for browse) ──
$user_id     = (int)($_SESSION['user_id'] ?? 0);
$unreadCount = $user_id ? getUnreadCount($conn, $user_id) : 0;

// ── Variables for the navbar include ──────────────────────────
$navTitle  = 'Browse Items';
$activeNav = 'browse'; // Highlights 'Browse' in the navbar

// ── Read filter inputs from URL query string ──────────────────
// Example URL: browse.php?search=wallet&category=Accessories
$search   = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');
$approved = STATUS_APPROVED; // Only show approved items to the public

// ============================================================
// DATABASE QUERY — fetch approved items with optional filters
// Builds the SQL dynamically depending on what filters are set.
// ============================================================
$sql    = 'SELECT i.*, u.name AS finder_name FROM items i LEFT JOIN users u ON i.user_id = u.id WHERE i.status = ?';
$params = [$approved];
$types  = 's';

// Add name search filter if provided
if ($search !== '') {
    $sql    .= ' AND i.item_name LIKE ?';
    $params[] = '%' . $search . '%';
    $types   .= 's';
}

// Add category filter if provided
if ($category !== '') {
    $sql    .= ' AND i.category = ?';
    $params[] = $category;
    $types   .= 's';
}

$sql .= ' ORDER BY i.id DESC'; // Newest items first

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include 'includes/head_user.php'; // CSS, fonts, icons ?>
    <?php include 'includes/map_head.php';  // Google Maps + Leaflet for popup map ?>
    <title>Browse Items | Lost &amp; Found</title>
</head>
<body>
    <?php include 'includes/navbar.php'; // User navigation bar ?>

    <div class="container">

        <!-- Page heading -->
        <div class="page-header">
            <h2><i class="fas fa-search"></i> Browse Verified Items</h2>
        </div>

        <!-- ============================================================
             SEARCH & FILTER FORM
             GET method — filters are visible in the URL for shareability.
             Dropown populated from ITEM_CATEGORIES constant in config.php.
             ============================================================ -->
        <form class="filter-form" method="GET">

            <!-- Text search by item name -->
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search by item name...">

            <!-- Category dropdown filter -->
            <select name="category">
                <option value="">All Categories</option>
                <?php foreach (ITEM_CATEGORIES as $cat): ?>
                    <option value="<?= htmlspecialchars($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="btn btn-primary">
                <i class="fas fa-search"></i> Search
            </button>

            <!-- Clear button only appears when a filter is active -->
            <?php if ($search || $category): ?>
                <a href="browse.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Clear
                </a>
            <?php endif; ?>

        </form>

        <!-- ============================================================
             ITEMS GRID or EMPTY STATE
             ============================================================ -->
        <?php if (count($items) === 0): ?>

            <!-- Empty state when no items match the filters -->
            <div class="empty-state">
                <i class="fas fa-box-open"></i>
                <p>No approved items found.</p>
                <?php if ($search || $category): ?>
                    <a href="browse.php" class="btn btn-secondary">Clear Filters</a>
                <?php endif; ?>
            </div>

        <?php else: ?>

            <!-- Grid of item cards — one card per found item -->
            <div class="items-grid">
                <?php foreach ($items as $row):

                    // ── Parse location string ──────────────────────────
                    // Location is stored as "lat,lng|Human readable text"
                    // If it has coordinates, we can show a popup map on click.
                    $locRaw  = $row['location'];
                    $locText = $locRaw;
                    $locLat  = null;
                    $locLng  = null;
                    if (strpos($locRaw, '|') !== false) {
                        $parts  = explode('|', $locRaw, 2);
                        $coords = explode(',', $parts[0]);
                        if (count($coords) === 2 && is_numeric($coords[0])) {
                            $locLat  = (float)$coords[0];
                            $locLng  = (float)$coords[1];
                            $locText = $parts[1];
                        }
                    }

                    // ── Main image or placeholder ──────────────────────
                    $mainImg = !empty($row['image'])
                        ? htmlspecialchars($row['image'])
                        : 'https://placehold.co/600x400/E8F4FD/0077B6?text=No+Image';

                    $fndr = htmlspecialchars($row['finder_name'] ?? 'Anonymous');
                ?>
                    <!-- ── Single Item Card ─────────────────────────── -->
                    <div class="item-card">

                        <!-- Main image with "Verified" badge overlay -->
                        <div class="card-img-wrap">
                            <img class="card-img" id="bimg<?= $row['id'] ?>"
                                 src="<?= $mainImg ?>"
                                 alt="<?= htmlspecialchars($row['item_name']) ?>"
                                 onerror="this.src='https://placehold.co/600x400/E8F4FD/0077B6?text=No+Image'">
                            <span class="verified-badge">
                                <i class="fas fa-check-circle"></i> Verified
                            </span>
                        </div>

                        <!-- Thumbnail strip for items with multiple photos (up to 3) -->
                        <?php if (!empty($row['image2']) || !empty($row['image3'])): ?>
                            <div class="thumb-strip">
                                <img src="<?= $mainImg ?>" class="active"
                                     onclick="switchImg(this,'bimg<?= $row['id'] ?>')" alt="Photo 1">
                                <?php if (!empty($row['image2'])): ?>
                                    <img src="<?= htmlspecialchars($row['image2']) ?>"
                                         onclick="switchImg(this,'bimg<?= $row['id'] ?>')" alt="Photo 2">
                                <?php endif; ?>
                                <?php if (!empty($row['image3'])): ?>
                                    <img src="<?= htmlspecialchars($row['image3']) ?>"
                                         onclick="switchImg(this,'bimg<?= $row['id'] ?>')" alt="Photo 3">
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <!-- Card text content -->
                        <div class="card-content">

                            <!-- Item name and category badge -->
                            <div class="item-title">
                                <?= htmlspecialchars($row['item_name']) ?>
                                <?php if (!empty($row['category'])): ?>
                                    <span class="cat-badge"><?= htmlspecialchars($row['category']) ?></span>
                                <?php endif; ?>
                            </div>

                            <!-- Short description (first 110 characters) -->
                            <p class="item-desc">
                                <?= htmlspecialchars(mb_substr($row['description'], 0, 110, 'UTF-8')) ?>&hellip;
                            </p>

                            <!-- Location, date found, and finder name -->
                            <div class="meta-row">
                                <span>
                                    <i class="fas fa-map-marker-alt"></i>
                                    <?php if ($locLat !== null): ?>
                                        <!-- Clickable location that opens a popup map -->
                                        <span class="loc-link"
                                              onclick="showPopupMap(<?= $locLat ?>, <?= $locLng ?>, <?= htmlspecialchars(json_encode($locText), ENT_QUOTES, 'UTF-8') ?>)">
                                            <?= htmlspecialchars($locText) ?>
                                        </span>
                                    <?php else: ?>
                                        <?= htmlspecialchars($locText) ?>
                                    <?php endif; ?>
                                </span>
                                <span>
                                    <i class="fas fa-calendar-alt"></i>
                                    <?= !empty($row['found_date']) ? date('M d, Y', strtotime($row['found_date'])) : 'N/A' ?>
                                </span>
                                <span><i class="fas fa-user"></i> <?= $fndr ?></span>
                            </div>

                            <!-- Action buttons: View details or call the finder -->
                            <div class="card-actions-row">
                                <a href="item_details.php?id=<?= $row['id'] ?>" class="btn-card-view">
                                    <i class="fas fa-eye"></i> View
                                </a>
                                <a href="tel:<?= htmlspecialchars($row['contact']) ?>" class="btn-card-contact">
                                    <i class="fas fa-phone-alt"></i> Contact
                                </a>
                            </div>

                        </div>
                    </div>
                    <!-- ── End Item Card ────────────────────────────── -->

                <?php endforeach; ?>
            </div>
            <!-- End items grid -->

        <?php endif; ?>

    </div>

    <script src="js/app.js"></script>
    <script src="js/notifications.js"></script>
    <script>
      // Fallback if Google Maps API fails to load
      function handleMapsScriptError() {
        console.warn('Google Maps script failed to load on browse page.');
      }
    </script>
    <?php include 'includes/map_assets.php'; // Map popup initialization JS ?>
    <script src="js/map.js?v=4"></script>
</body>
</html>
