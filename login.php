<?php
// ============================================================
// FILE: login.php
// PURPOSE: Unified login page for both users and admins.
//          Users log in with email + password.
//          Admins log in with username + password.
//          Both use the same form — the server checks both tables.
// ============================================================

require_once 'includes/config.php';
include 'includes/audit.php'; // For logging successful logins to activity_log table

// ── Redirect if already logged in ──────────────────────────
// If a user is already logged in, skip the login page entirely
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}
// If an admin is already logged in, go to admin dashboard
if (isset($_SESSION['admin'])) {
    header('Location: admin/dashboard.php');
    exit();
}

// ── Form state variables ────────────────────────────────────
$message = $messageType = '';  // Alert message shown above the form
$locked  = false;              // If true, the form is hidden (too many attempts)

// ============================================================
// POST HANDLER — runs when the login form is submitted
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Step 1: Verify CSRF token (security check — prevents form hijacking)
    if (!csrf_verify()) {
        csrf_abort();
    }

    // Step 2: Rate limiting — allow max 5 login attempts per 5 minutes
    if (!rate_limit_check('login_user', 5, 300)) {
        $wait = ceil(rate_limit_remaining('login_user', 300) / 60);
        $message = "Too many login attempts. Wait {$wait} minute(s).";
        $messageType = 'error';
        $locked = true;

    } else {
        $loginId  = trim($_POST['login_id'] ?? '');  // Email (users) or username (admins)
        $password = $_POST['password'] ?? '';

        // Step 3: Basic input validation
        if ($loginId === '' || $password === '') {
            $message = 'Please enter your email and password.';
            $messageType = 'error';

        } else {

            // ── Try USER login first ──────────────────────────
            // Look up by email in the `users` table
            $stmt = $conn->prepare('SELECT id, name, password, is_banned FROM users WHERE email=? LIMIT 1');
            $stmt->bind_param('s', $loginId);
            $stmt->execute();
            $stmt->bind_result($uid, $uname, $hash, $banned);
            $userFound = $stmt->fetch();
            $stmt->close();

            if ($userFound && !$banned && password_verify($password, $hash)) {
                // Login successful — store user info in session
                $_SESSION['user_id']   = $uid;
                $_SESSION['user_name'] = $uname;

                audit_log($conn, 'user', $uid, $uname, 'login', '', '');
                header('Location: dashboard.php');
                exit();
            }

            // ── Try ADMIN login ───────────────────────────────
            // Look up by username in the `admin` table
            $stmt2 = $conn->prepare('SELECT id, username, password FROM admin WHERE username=? LIMIT 1');
            $stmt2->bind_param('s', $loginId);
            $stmt2->execute();
            $stmt2->bind_result($aid, $aname, $ahash);
            $adminFound = $stmt2->fetch();
            $stmt2->close();

            if ($adminFound && password_verify($password, $ahash)) {
                // Admin login successful — store admin info in session
                $_SESSION['admin']    = $aname;
                $_SESSION['admin_id'] = $aid;

                audit_log($conn, 'admin', $aid, $aname, 'login', '', '');
                header('Location: admin/dashboard.php');
                exit();
            }

            // Neither user nor admin matched
            $message = 'Invalid credentials.';
            $messageType = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include 'includes/head_user.php'; // CSS, fonts, icons ?>
    <title>Login | Lost &amp; Found</title>
</head>
<body class="auth-layout">

    <!-- ── Simple public navbar (Home + Register links) ── -->
    <div class="navbar">
        <div class="logo-area">
            <div class="logo-icon"><i class="fas fa-search-location"></i></div>
            <h3>Lost &amp; Found Portal</h3>
        </div>
        <div class="nav-links">
            <a href="index.php"><i class="fas fa-home"></i> Home</a>
            <a href="register.php"><i class="fas fa-user-plus"></i> Register</a>
        </div>
    </div>

    <!-- ============================================================
         LOGIN CARD
         Centered card with the login form.
         ============================================================ -->
    <div class="auth-wrap">
    <div class="auth-card">

        <!-- Card header with icon and title -->
        <div class="auth-icon-wrap">
            <div class="auth-icon-circle">
                <i class="fas fa-sign-in-alt"></i>
            </div>
            <h2>Welcome Back</h2>
            <p class="auth-subtitle">Sign in to your Lost &amp; Found account</p>
        </div>

        <!-- Alert message (error or success) shown after form submission -->
        <?php if ($message): ?>
            <div class="alert alert-<?= $messageType ?>">
                <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- Login form — hidden if account is rate-limited ($locked = true) -->
        <?php if (!$locked): ?>
            <form method="POST">
                <?= csrf_field() // Hidden CSRF token for security ?>

                <!-- Email / Username field -->
                <div class="input-group">
                    <i class="fas fa-user icon"></i>
                    <input type="text" name="login_id" placeholder="Email (user) or Username (admin)" required autocomplete="username">
                </div>

                <!-- Password field -->
                <div class="input-group">
                    <i class="fas fa-lock icon"></i>
                    <input type="password" name="password" placeholder="Password" required autocomplete="current-password">
                </div>

                <button type="submit" class="btn btn-primary btn-full">
                    <i class="fas fa-sign-in-alt"></i> Log In
                </button>
            </form>
        <?php endif; ?>

        <!-- Link to registration page -->
        <div class="auth-links">
            <p>Don't have an account? <a href="register.php">Create one</a></p>
        </div>

    </div>
    </div>

    <script src="js/app.js"></script>
</body>
</html>
