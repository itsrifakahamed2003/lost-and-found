<?php
include 'includes/auth.php';
require_once 'includes/config.php';
include 'includes/notifications.php';
include 'includes/audit.php';

$user_id     = (int)$_SESSION['user_id'];
$user_name   = $_SESSION['user_name'] ?? 'User';
$unreadCount = getUnreadCount($conn, $user_id);
$navTitle    = 'Add Item';
$activeNav   = 'add_item';

$message = $messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    if (!csrf_verify()) {
        csrf_abort();
    }

    $item_name    = trim($_POST['item_name'] ?? '');
    $description  = trim($_POST['description'] ?? '');
    $location     = trim($_POST['location'] ?? '');
    $found_date   = trim($_POST['found_date'] ?? '');
    $contact      = trim($_POST['contact'] ?? '');
    $category     = trim($_POST['category'] ?? 'General');

    if (!$item_name || !$description || !$location || !$found_date || !$contact) {
        $message = 'All fields are required.';
        $messageType = 'error';
    } elseif (!preg_match('/^\d{10}$/', $contact)) {
        $message = 'Contact must be exactly 10 digits.';
        $messageType = 'error';
    } elseif (empty($_FILES['image']['tmp_name'])) {
        $message = 'Please upload a primary image.';
        $messageType = 'error';
    } else {
        $img1 = save_uploaded_image($_FILES['image']);
        if (!$img1) {
            $message = 'Primary image invalid. Use JPG/PNG/GIF under 5MB.';
            $messageType = 'error';
        } else {
            $img2 = (!empty($_FILES['image2']['tmp_name'])) ? save_uploaded_image($_FILES['image2']) : '';
            $img3 = (!empty($_FILES['image3']['tmp_name'])) ? save_uploaded_image($_FILES['image3']) : '';
            $pending = STATUS_PENDING;

            $stmt = $conn->prepare('INSERT INTO items (user_id, item_name, description, image, image2, image3, location, found_date, contact, category, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('issssssssss', $user_id, $item_name, $description, $img1, $img2, $img3, $location, $found_date, $contact, $category, $pending);

            if ($stmt->execute()) {
                $item_id = (int)$stmt->insert_id;
                $stmt->close();

                // Notify the USER only (their own confirmation)
                addNotification($conn, $user_id, 'item_added', "Your item '{$item_name}' was submitted and is awaiting admin approval.", $item_id, true, false);
                // Notify the ADMIN only (separate row, admin-worded message, never shown to the user)
                addNotification($conn, $user_id, 'item_added', "New item '{$item_name}' was submitted by {$user_name} and needs review.", $item_id, false, true);
                audit_log($conn, 'user', $user_id, $user_name, 'item_upload', $item_name, "Item ID:{$item_id}");

                header('Location: my_items.php');
                exit();
            } else {
                $stmt->close();
                $message = 'Database error. Try again.';
                $messageType = 'error';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include 'includes/head_user.php'; ?>
    <?php include 'includes/map_head.php'; ?>
    <title>Add Item | Lost &amp; Found</title>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="container-sm">
        <div class="form-card">
            <div class="card-header-gradient">
                <h2><i class="fas fa-plus-circle"></i> Report Found Item</h2>
                <p>Help someone get their item back</p>
            </div>

            <div class="card-body">
                <?php if ($message): ?>
                    <div class="alert alert-<?= $messageType === 'error' ? 'error' : 'success' ?>">
                        <i class="fas fa-<?= $messageType === 'error' ? 'exclamation-triangle' : 'check-circle' ?>"></i>
                        <?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" id="addForm">
                    <?= csrf_field() ?>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-tag"></i> Item Name <span class="req">*</span>
                        </label>
                        <input type="text" name="item_name" placeholder="e.g. Black Leather Wallet" required maxlength="200">
                        <span class="hint"><i class="fas fa-lightbulb"></i> Be specific to help owners identify their item</span>
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-th-list"></i> Category
                        </label>
                        <select name="category">
                            <?php foreach (ITEM_CATEGORIES as $cat): ?>
                                <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-align-left"></i> Description <span class="req">*</span>
                        </label>
                        <textarea name="description" placeholder="Describe the item in detail (color, brand, unique marks, etc.)" required maxlength="2000"></textarea>
                    </div>

                    <div class="img-sec">
                        <div class="img-title">
                            <i class="fas fa-images"></i> Item Photos (up to 3)
                        </div>
                        <div class="img-upload-grid">
                            <div class="img-upload-slot">
                                <div class="img-upload-label">Primary <span class="req">*</span></div>
                                <input type="file" name="image" accept="image/jpeg,image/png,image/gif" required onchange="prevImg(this,'pv1','ph1')">
                                <img id="pv1" class="img-preview" alt="Preview 1">
                            </div>
                            <div class="img-upload-slot">
                                <div class="img-upload-label">Photo 2 <span class="label-optional">(optional)</span></div>
                                <input type="file" name="image2" accept="image/jpeg,image/png,image/gif" onchange="prevImg(this,'pv2','ph2')">
                                <img id="pv2" class="img-preview" alt="Preview 2">
                            </div>
                            <div class="img-upload-slot">
                                <div class="img-upload-label">Photo 3 <span class="label-optional">(optional)</span></div>
                                <input type="file" name="image3" accept="image/jpeg,image/png,image/gif" onchange="prevImg(this,'pv3','ph3')">
                                <img id="pv3" class="img-preview" alt="Preview 3">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-map-marker-alt"></i> Location Found <span class="req">*</span>
                        </label>
                        <div class="map-search">
                            <input type="text" id="mapQ" placeholder="Search location…"
                                   onkeypress="if(event.key==='Enter'){event.preventDefault();searchLocation()}">
                            <button type="button" onclick="searchLocation()">
                                <i class="fas fa-search"></i> Search
                            </button>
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
                        <input type="hidden" name="location" id="locInput" required>
                        <div class="map-coords" id="coordsDisp">
                            Click on the map or use search to set the exact location (you can drag the pin to fine-tune it)
                        </div>
                        <a href="#" class="manual-loc-toggle" onclick="toggleManualLocation();return false">
                            Having trouble with the map? Enter location manually &rarr;
                        </a>
                        <div id="mapFallback" class="manual-loc-box">
                            <input type="text" id="manualLoc" placeholder="e.g. 6.9271,79.8612|Galle Face">
                            <button type="button" onclick="useManualLocation()">Use this location</button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-calendar-alt"></i> Date Found <span class="req">*</span>
                        </label>
                        <input type="date" name="found_date" required max="<?= date('Y-m-d') ?>">
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-phone-alt"></i> Contact Phone <span class="req">*</span>
                        </label>
                        <input type="tel" name="contact" placeholder="10-digit phone number" required pattern="\d{10}" maxlength="10">
                        <span class="hint"><i class="fas fa-shield-alt"></i> Owners will use this to reach you</span>
                    </div>

                    <div class="form-action-row">
                        <button type="submit" name="submit" class="btn btn-primary">
                            <i class="fas fa-cloud-upload-alt"></i> Submit Item
                        </button>
                        <a href="dashboard.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <footer>
        <i class="fas fa-hand-sparkles"></i> Every reported item brings hope.
    </footer>

    <script src="js/app.js"></script>
    <script src="js/validation.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            validateItemForm('addForm', 'locInput');
            initUnsavedWarning('addForm');
        });

        function toggleManualLocation() {
            const fb = document.getElementById('mapFallback');
            const mapEl = document.getElementById('map');
            if (!fb) return;
            fb.style.display = (fb.style.display === 'none' || fb.style.display === '') ? 'block' : 'none';
            if (mapEl) mapEl.style.opacity = (fb.style.display === 'block') ? '0.35' : '';
        }

        function useManualLocation() {
            const val = document.getElementById('manualLoc').value.trim();
            if (!val) { alert('Please enter a location.'); return; }
            document.getElementById('locInput').value = val;
            document.getElementById('coordsDisp').innerHTML =
                '<i class="fas fa-check-circle"></i> Manual location set: ' + val;
            document.getElementById('mapFallback').style.display = 'none';
        }

        function prevImg(input, previewId) {
            const preview = document.getElementById(previewId);
            if (input.files && input.files[0] && preview) {
                const reader = new FileReader();
                reader.onload = e => {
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
                initMap('map');
            } else {
                handleMapError('Leaflet failed to load');
                var fb = document.getElementById('mapFallback');
                if (fb) fb.style.display = 'block';
            }
        });
    </script>
</body>
</html>
