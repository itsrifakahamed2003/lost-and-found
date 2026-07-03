<?php
// ============================================================
// FILE: includes/auth.php
// PURPOSE: User authentication guard.
//          Include this at the TOP of any page that only
//          logged-in USERS should access (dashboard, add_item, etc.)
//
// What it does:
//   1. If no user is logged in → redirects to login.php
//   2. If an admin is logged in (not a user) → redirects to admin panel
//
// Requires config.php to already be loaded (for session).
// ============================================================

require_once __DIR__ . '/config.php';

// Check if a regular user is logged in via $_SESSION['user_id']
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// If somehow an admin landed here, send them to the admin dashboard
if (isset($_SESSION['admin'])) {
    header('Location: admin/dashboard.php');
    exit();
}
