<?php
include 'includes/auth.php';
require_once 'includes/config.php';
include 'includes/notifications.php';
include 'includes/audit.php';

$user_id   = (int)$_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? '';
$id        = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    header('Location: my_items.php');
    exit();
}

$stmt = $conn->prepare('SELECT * FROM items WHERE id=? AND user_id=? LIMIT 1');
$stmt->bind_param('ii', $id, $user_id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$data) {
    header('Location: my_items.php');
    exit();
}

$locRaw     = $data['location'];
$locDisplay = $locRaw;
$initLat    = null;
$initLng    = null;

if (strpos($locRaw, '|') !== false) {
    $parts  = explode('|', $locRaw, 2);
    $coords = explode(',', $parts[0]);
    if (count($coords) === 2 && is_numeric($coords[0])) {
        $initLat    = (float)$coords[0];
        $initLng    = (float)$coords[1];
        $locDisplay = $parts[1];
    }
}

$message = $messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    if (!csrf_verify()) {
        csrf_abort();
    }

    $nName     = trim($_POST['item_name'] ?? '');
    $nDesc     = trim($_POST['description'] ?? '');
    $nLoc      = trim($_POST['location'] ?? '');
    $nDate     = trim($_POST['found_date'] ?? '');
    $nContact  = trim($_POST['contact'] ?? '');
    $nCategory = trim($_POST['category'] ?? ($data['category'] ?? 'General'));

    if (!$nName || !$nDesc || !$nLoc || !$nDate || !$nContact) {
        $message     = 'All fields are required.';
        $messageType = 'error';
    } elseif (!preg_match('/^\d{10}$/', $nContact)) {
        $message     = 'Contact must be exactly 10 digits.';
        $messageType = 'error';
    } else {
        $newImg1 = !empty($_FILES['image']['tmp_name'])  ? save_uploaded_image($_FILES['image'])  : $data['image'];
        $newImg2 = !empty($_FILES['image2']['tmp_name']) ? save_uploaded_image($_FILES['image2']) : $data['image2'];
        $newImg3 = !empty($_FILES['image3']['tmp_name']) ? save_uploaded_image($_FILES['image3']) : $data['image3'];

        $stmt2 = $conn->prepare(
            'INSERT INTO item_edit_requests
                (item_id, user_id, new_item_name, new_description, new_category, new_location, new_found_date, new_contact, new_image, new_image2, new_image3)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt2->bind_param('iisssssssss',
            $id, $user_id, $nName, $nDesc, $nCategory, $nLoc, $nDate, $nContact, $newImg1, $newImg2, $newImg3
        );

        if ($stmt2->execute()) {
            // Notify the USER only (their own confirmation)
            addNotification($conn, $user_id, 'edit_request', "Your edit request for '{$data['item_name']}' is awaiting admin approval.", $id, true, false);
            // Notify the ADMIN only (separate row, admin-worded message, never shown to the user)
            addNotification($conn, $user_id, 'edit_request', "{$user_name} submitted an edit request for '{$data['item_name']}' — needs review.", $id, false, true);
            audit_log($conn, 'user', $user_id, $user_name, 'edit_request', $data['item_name'], "Item ID:{$id}");
            $_SESSION['flash'] = 'Edit request submitted. It will be reviewed by an admin.';
            header('Location: my_items.php');
            exit();
        } else {
            $message     = 'Failed to submit edit request. Please try again.';
            $messageType = 'error';
        }
        $stmt2->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include 'includes/head_user.php'; ?>
    <?php include 'includes/map_head.php'; ?>
    <title>Edit Item | Lost &amp; Found</title>
</head>
<body>
    <div class="navbar">
        <div class="logo-area">
            <div class="logo-icon"><i class="fas fa-search-location"></i></div>
            <h3>Edit Item</h3>
        </div>
        <div class="nav-links">
            <a href="index.php"><i class="fas fa-home"></i> Home</a>
            <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="add_item.php"><i class="fas fa-plus-circle"></i> Add Item</a>
            <a href="my_items.php"><i class="fas fa-box"></i> My Items</a>
            <a href="logout.php" class="logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <div class="container">
        <div class="form-card">
            <div class="card-header">
                <h2><i class="fas fa-edit"></i> Edit Item Request</h2>
                <p class="subtitle">Changes will be reviewed before going live</p>
            </div>

            <div class="card-body">
                <?php if ($message): ?>
                    <div class="alert alert-<?= $messageType ?>">
                        <i class="fas fa-exclamation-triangle"></i><?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" id="editForm">
                    <?= csrf_field() ?>

                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Item Name <span class="req">*</span></label>
                        <input type="text" name="item_name" value="<?= htmlspecialchars($data['item_name']) ?>" required maxlength="200">
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-align-left"></i> Description <span class="req">*</span></label>
                        <textarea name="description" required maxlength="2000"><?= htmlspecialchars($data['description']) ?></textarea>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-th-list"></i> Category <span class="req">*</span></label>
                        <select name="category" required>
                            <?php foreach (ITEM_CATEGORIES as $cat): ?>
                                <option value="<?= htmlspecialchars($cat) ?>" <?= ($data['category'] ?? 'General') === $cat ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="img-sec">
                        <div class="img-title"><i class="fas fa-images"></i> Update Photos <span class="label-optional">(leave blank to keep existing)</span></div>
                        <div class="img-upload-grid">
                            <div class="img-upload-slot">
                                <div class="img-upload-label">Primary Photo</div>
                                <?php if (!empty($data['image'])): ?>
                                    <img src="<?= htmlspecialchars($data['image']) ?>" class="img-preview show" alt="Current photo 1">
                                <?php endif; ?>
                                <input type="file" name="image" accept="image/jpeg,image/png,image/gif" onchange="prevImg(this,'pv1')">
                                <img id="pv1" class="img-preview" alt="New preview 1">
                            </div>
                            <div class="img-upload-slot">
                                <div class="img-upload-label">Photo 2 <span class="label-optional">(optional)</span></div>
                                <?php if (!empty($data['image2'])): ?>
                                    <img src="<?= htmlspecialchars($data['image2']) ?>" class="img-preview show" alt="Current photo 2">
                                <?php endif; ?>
                                <input type="file" name="image2" accept="image/jpeg,image/png,image/gif" onchange="prevImg(this,'pv2')">
                                <img id="pv2" class="img-preview" alt="New preview 2">
                            </div>
                            <div class="img-upload-slot">
                                <div class="img-upload-label">Photo 3 <span class="label-optional">(optional)</span></div>
                                <?php if (!empty($data['image3'])): ?>
                                    <img src="<?= htmlspecialchars($data['image3']) ?>" class="img-preview show" alt="Current photo 3">
                                <?php endif; ?>
                                <input type="file" name="image3" accept="image/jpeg,image/png,image/gif" onchange="prevImg(this,'pv3')">
                                <img id="pv3" class="img-preview" alt="New preview 3">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-map-marker-alt"></i> Location <span class="req">*</span></label>
                        <div class="map-search">
                            <input type="text" id="mapQ" placeholder="Search location…" onkeypress="if(event.key==='Enter'){event.preventDefault();searchLocation()}">
                            <button type="button" onclick="searchLocation()"><i class="fas fa-search"></i> Search</button>
                        </div>
                        <div class="loc-detect-row">
                            <button type="button" class="loc-detect-btn" onclick="autoDetectLocation()">
                                <i class="fas fa-location-arrow"></i> Use my current location
                            </button>
                            <button type="button" class="loc-detect-btn" onclick="pickOnGoogleMaps()">
                                <i class="fas fa-map-marked-alt"></i> Pick on Google Maps
                            </button>
                        </div>
                        <div class="gmaps-paste-row">
                            <input type="text" id="gmapsCoords" placeholder="Paste Google Maps coordinates, e.g. 6.9271, 79.8612">
                            <button type="button" class="loc-detect-btn" onclick="useGoogleCoords()">
                                <i class="fas fa-check"></i> Set location
                            </button>
                        </div>
                        <div id="map"></div>
                        <input type="hidden" name="location" id="locInput" value="<?= htmlspecialchars($data['location']) ?>" required>
                        <div class="map-coords" id="coordsDisp">
                            <?php if ($initLat): ?>
                                Location set: <?= htmlspecialchars($locDisplay) ?> (drag the pin to fine-tune)
                            <?php else: ?>
                                Click map, search, or use "Use my current location" (you can drag the pin to fine-tune)
                            <?php endif; ?>
                        </div>
                        <div class="manual-loc-toggle">
                            <a href="#" onclick="toggleManualLocation();return false">Trouble with map? Enter location manually →</a>
                        </div>
                        <div id="mapFallback" class="manual-loc-box" style="display:none">
                            <div class="field-hint">Enter address/landmark or "lat,lng|Name"</div>
                            <div class="loc-detect-row">
                                <input type="text" id="manualLoc" placeholder="e.g. 6.9271,79.8612|Colombo Fort" value="<?= htmlspecialchars($data['location']) ?>">
                                <button type="button" class="loc-detect-btn" onclick="useManualLocation()">Use this</button>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-calendar-alt"></i> Date Found <span class="req">*</span></label>
                        <input type="date" name="found_date" value="<?= htmlspecialchars($data['found_date'] ?? '') ?>" required max="<?= date('Y-m-d') ?>">
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-phone-alt"></i> Contact Phone <span class="req">*</span></label>
                        <input type="tel" name="contact" value="<?= htmlspecialchars($data['contact']) ?>" required pattern="\d{10}" maxlength="10">
                    </div>

                    <div class="btn-group">
                        <button type="submit" name="update" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Submit Edit Request</button>
                        <a href="my_items.php" class="btn btn-secondary"><i class="fas fa-times"></i> Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <footer>&copy; <?= date('Y') ?> Lost &amp; Found Portal</footer>

    <script src="js/app.js"></script>
    <script src="js/validation.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            validateItemForm('editForm', 'locInput');
            initUnsavedWarning('editForm');
        });

        function toggleManualLocation() {
            var fb    = document.getElementById('mapFallback');
            var mapEl = document.getElementById('map');
            if (!fb) return;
            if (fb.style.display === 'none' || fb.style.display === '') {
                fb.style.display = 'block';
                if (mapEl) mapEl.style.opacity = '0.35';
            } else {
                fb.style.display = 'none';
                if (mapEl) mapEl.style.opacity = '';
            }
        }

        function useManualLocation() {
            var val      = ((document.getElementById('manualLoc') || {}).value || '').trim();
            var locInput = document.getElementById('locInput');
            var disp     = document.getElementById('coordsDisp');
            if (!val) { alert('Please enter a location.'); return; }
            if (locInput) locInput.value = val;
            if (disp) disp.innerHTML = '<i class="fas fa-check-circle"></i> Manual: ' + val;
            var fb = document.getElementById('mapFallback');
            if (fb) fb.style.display = 'none';
        }

        function prevImg(input, previewId) {
            var preview = document.getElementById(previewId);
            if (input.files && input.files[0] && preview) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.classList.add('show');
                };
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
    <?php include 'includes/map_assets.php'; ?>
    <script src="js/map.js?v=3"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof L !== 'undefined') {
                <?php if ($initLat && $initLng): ?>
                    initMap('map', <?= $initLat ?>, <?= $initLng ?>, 15);
                <?php else: ?>
                    initMap('map');
                <?php endif; ?>
            } else {
                handleMapError('Leaflet failed to load');
                var fb = document.getElementById('mapFallback');
                if (fb) fb.style.display = 'block';
            }
        });
    </script>
</body>
</html>
