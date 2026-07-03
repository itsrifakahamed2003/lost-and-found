<?php
// ============================================================
// FILE: register.php
// PURPOSE: New user registration page.
//          Collects name, email, and password.
//          Validates input, hashes the password, and saves to `users` table.
//          On success, redirects to login.php after 2 seconds.
// ============================================================

require_once 'includes/config.php';
include 'includes/audit.php'; // For logging the registration to activity_log

// ── Form state variables ────────────────────────────────────
$message = $messageType = '';
$form = ['name' => '', 'email' => '']; // Keeps form values after a failed submission

// ============================================================
// POST HANDLER — runs when the registration form is submitted
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Step 1: CSRF check — prevents cross-site form submissions
    if (!csrf_verify()) {
        csrf_abort();
    }

    // Step 2: Read and clean form inputs
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Keep filled-in values so the form doesn't go blank on error
    $form = [
        'name'  => htmlspecialchars($name),
        'email' => htmlspecialchars($email)
    ];

    // Step 3: Validate all fields
    if (!$name || !$email || !$password) {
        $message = 'All fields required.';
        $messageType = 'error';
    } elseif (mb_strlen($name, 'UTF-8') > 100) {
        $message = 'Name must be 100 characters or fewer.';
        $messageType = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Enter a valid email.';
        $messageType = 'error';
    } elseif (strlen($password) < 8) {
        $message = 'Password must be at least 8 characters.';
        $messageType = 'error';

    } else {
        // Step 4: Check if email is already taken
        $s = $conn->prepare('SELECT id FROM users WHERE email=? LIMIT 1');
        $s->bind_param('s', $email);
        $s->execute();
        $s->store_result();

        if ($s->num_rows > 0) {
            $message = 'Email already registered.';
            $messageType = 'error';
        } else {
            // Step 5: Hash the password (never store plain text passwords)
            $hash = password_hash($password, PASSWORD_DEFAULT);

            // Step 6: Insert new user into the `users` table
            $s2 = $conn->prepare('INSERT INTO users (name, email, password) VALUES (?,?,?)');
            $s2->bind_param('sss', $name, $email, $hash);

            if ($s2->execute()) {
                $newId = (int)$s2->insert_id;
                audit_log($conn, 'user', $newId, $name, 'register', '', 'New user registered');

                $message = 'Registration successful! Redirecting…';
                $messageType = 'success';
                // Auto-redirect to login page after 2 seconds
                header('Refresh: 2; url=login.php');
            } else {
                $message = 'Registration failed. Try again.';
                $messageType = 'error';
            }
            $s2->close();
        }
        $s->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include 'includes/head_user.php'; // CSS, fonts, icons ?>
    <title>Register | Lost &amp; Found</title>
</head>
<body class="auth-layout">

    <!-- ── Simple public navbar (Home + Login links) ── -->
    <div class="navbar">
        <div class="logo-area">
            <div class="logo-icon"><i class="fas fa-search-location"></i></div>
            <h3>Lost &amp; Found Portal</h3>
        </div>
        <div class="nav-links">
            <a href="index.php"><i class="fas fa-home"></i> Home</a>
            <a href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
        </div>
    </div>

    <!-- ============================================================
         REGISTRATION CARD
         Centered card with the registration form.
         ============================================================ -->
    <div class="auth-wrap">
        <div class="auth-card">

            <!-- Card header with icon and title -->
            <div class="auth-icon-wrap">
                <div class="auth-icon-circle"><i class="fas fa-user-plus"></i></div>
                <h2>Create Account</h2>
                <p class="auth-subtitle">Join our community of helpers</p>
            </div>

            <!-- Alert message (error or success) shown after form submission -->
            <?php if ($message): ?>
                <div class="alert alert-<?= $messageType ?>">
                    <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-triangle' ?>"></i>
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <?= csrf_field() // Hidden CSRF token for security ?>

                <!-- Full Name field -->
                <div class="input-group">
                    <i class="fas fa-user icon"></i>
                    <input type="text" name="name" placeholder="Full Name" required value="<?= $form['name'] ?>" autocomplete="name">
                </div>

                <!-- Email field -->
                <div class="input-group">
                    <i class="fas fa-envelope icon"></i>
                    <input type="email" name="email" placeholder="Email Address" required value="<?= $form['email'] ?>" autocomplete="email">
                </div>

                <!-- Password field (min 8 characters) -->
                <div class="input-group">
                    <i class="fas fa-lock icon"></i>
                    <input type="password" name="password" id="pw" placeholder="Password (min 8 chars)" required minlength="8" autocomplete="new-password">
                </div>

                <!-- Password strength indicator bar (controlled by validation.js) -->
                <div class="strength-bar">
                    <div class="strength-fill" id="sf"></div>
                </div>
                <span class="strength-text" id="st">Enter a password</span>

                <button type="submit" class="btn btn-primary btn-full">
                    <i class="fas fa-user-check"></i> Register
                </button>
            </form>

            <!-- Link to login page for returning users -->
            <div class="auth-links">
                <p>Already have an account? <a href="login.php">Sign In</a></p>
            </div>

        </div>
    </div>

    <script src="js/app.js"></script>
    <script src="js/validation.js"></script>
    <script>
        // Initialize the password strength bar
        // 'pw' = password input id, 'sf' = strength fill bar id, 'st' = strength text id
        document.addEventListener('DOMContentLoaded', function() {
            initPasswordStrength('pw', 'sf', 'st');
        });
    </script>
</body>
</html>
