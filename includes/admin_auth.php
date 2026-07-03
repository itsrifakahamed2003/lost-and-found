<?php
// ============================================================
// FILE: includes/admin_auth.php
// PURPOSE: Admin authentication guard.
//          Include this at the TOP of every admin panel page.
//
// What it does:
//   1. If no admin is logged in → redirects to admin_login.php
//   2. If a regular user is logged in (not admin) → redirects to user dashboard
//
// $_SESSION['admin']    = admin username (e.g. "Admin")
// $_SESSION['admin_id'] = admin ID number from the admin table
// ============================================================

require_once __DIR__ . '/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin'])) {
    header('Location: admin_login.php');
    exit();
}

// If a regular user somehow got here, send them back to user area
if (isset($_SESSION['user_id']) && !isset($_SESSION['admin'])) {
    header('Location: ../dashboard.php');
    exit();
}
