<?php
require_once '../includes/config.php';
include '../includes/audit.php';

if (isset($_SESSION['admin'])) {
    header('Location: dashboard.php');
    exit();
}

$message = $messageType = '';
$locked  = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        csrf_abort();
    }

    if (!rate_limit_check('login_admin', 5, 300)) {
        $wait   = ceil(rate_limit_remaining('login_admin', 300) / 60);
        $message = "Too many attempts. Wait {$wait} minute(s).";
        $messageType = 'error';
        $locked = true;
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            $message = 'Please enter username and password.';
            $messageType = 'error';
        } else {
            $stmt = $conn->prepare('SELECT id, username, password FROM admin WHERE username=? LIMIT 1');
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $stmt->bind_result($aid, $aname, $ahash);
            $found = $stmt->fetch();
            $stmt->close();

            if ($found && password_verify($password, $ahash)) {
                $_SESSION['admin']    = $aname;
                $_SESSION['admin_id'] = $aid;

                audit_log($conn, 'admin', $aid, $aname, 'login', '', '');
                header('Location: dashboard.php');
                exit();
            }

            $message = 'Invalid admin credentials.';
            $messageType = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include '../includes/head_admin.php'; ?>
    <title>Admin Login | Lost &amp; Found</title>
</head>
<body>
    <div class="admin-login-bg">
        <div class="admin-login-card">
            <div class="admin-login-header">
                <div class="shield-icon">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <h2>Admin Panel</h2>
                <p class="subtitle">Restricted access &mdash; authorised personnel only</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <?= csrf_field() ?>

                <div class="input-group">
                    <i class="fas fa-user-shield icon"></i>
                    <input type="text" name="username" placeholder="Admin Username"
                           required autocomplete="username" <?= $locked ? 'disabled' : '' ?>>
                </div>

                <div class="input-group">
                    <i class="fas fa-lock icon"></i>
                    <input type="password" name="password" placeholder="Admin Password"
                           required <?= $locked ? 'disabled' : '' ?>>
                </div>

                <button type="submit" class="btn btn-primary btn-full mt-half"
                        <?= $locked ? 'disabled' : '' ?>>
                    <i class="fas fa-sign-in-alt"></i>
                    <?= $locked ? 'Try Again Later' : 'Login to Admin Panel' ?>
                </button>
            </form>

            <div class="admin-login-links">
                <a href="../login.php">
                    <i class="fas fa-arrow-left"></i> User Login
                </a>
                <a href="../index.php">
                    <i class="fas fa-home"></i> Home
                </a>
            </div>
        </div>
    </div>

    <script src="../js/app.js"></script>
</body>
</html>
