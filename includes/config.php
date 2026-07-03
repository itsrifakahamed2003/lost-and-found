<?php
// ============================================================
// FILE: includes/config.php
// PURPOSE: Main configuration file — loaded on EVERY page.
//          Sets up the database connection, constants, session,
//          security headers, CSRF protection, and helper functions.
// ============================================================


// ============================================================
// SECTION 1 — STATUS CONSTANTS
// These are the three possible statuses for any found item.
// Used throughout the app instead of typing raw strings like 'pending'.
// ============================================================
define('STATUS_PENDING',  'pending');   // Item submitted, waiting for admin review
define('STATUS_APPROVED', 'approved');  // Admin approved — visible to public
define('STATUS_REJECTED', 'rejected'); // Admin rejected — not visible to public


// ============================================================
// SECTION 2 — SUPPORT CONTACT INFO
// Shown in the Contact section on the home page (index.php).
// Change these to your real email and phone number.
// ============================================================
define('SUPPORT_EMAIL', 'user@gmail.com');
define('SUPPORT_PHONE', '+94753651319');


// ============================================================
// SECTION 3 — ITEM CATEGORIES
// List of all allowed categories for a found item.
// Used in the Add Item form (add_item.php) and Browse filter (browse.php).
// To add a new category, just add a new string to this array.
// ============================================================
const ITEM_CATEGORIES = [
    'General',
    'Electronics',
    'Mobile Phones',
    'Laptops & Tablets',
    'Clothing',
    'Footwear',
    'Accessories',
    'Jewellery & Watches',
    'Keys & Keychains',
    'Documents & IDs',
    'Books & Stationery',
    'Toys & Games',
    'Sports & Fitness',
    'Bags & Backpacks',
    'Umbrellas',
    'Glasses & Sunglasses',
    'Wallets & Purses',
    'Other'
];


// ============================================================
// SECTION 4 — GOOGLE MAPS API KEY
// Required for the location picker on Add Item page and the map
// shown on Browse and Item Details pages.
// Get your own key at: https://console.cloud.google.com/
// Enable: Maps JavaScript API + Geocoding API
// ============================================================
define('GOOGLE_MAPS_API_KEY', 'AIzaSyAiZO1LeGQWHT-H26LlKg6bkTCriJIVQ8E');


// ============================================================
// SECTION 5 — DEBUG MODE
// APP_DEBUG = true  → shows all PHP errors on screen (use during development)
// APP_DEBUG = false → hides errors from users, writes them to logs/error.log (use in production)
// ============================================================
define('APP_DEBUG', true);

if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', __DIR__ . '/../logs/error.log');
}


// ============================================================
// SECTION 6 — SECURITY HEADERS
// Sent on every page load to protect against common attacks:
//   X-Frame-Options      → prevents the site being embedded in iframes (clickjacking)
//   X-Content-Type       → stops browser guessing file types
//   X-XSS-Protection     → basic XSS filter in older browsers
//   Referrer-Policy      → controls what URL is sent to external sites
//   Permissions-Policy   → controls which browser features this site can use
// ============================================================
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(self), microphone=(), camera=()');


// ============================================================
// SECTION 6B — DYNAMIC BASE URL
// Automatically detects the app's web path (e.g. "/Als FOUND" or
// "/found-items-app") no matter what the folder is named or where
// it sits inside htdocs. This is used everywhere instead of
// hardcoding a folder name, so links never 404 again.
// ============================================================
$docRoot     = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
$projectRoot = str_replace('\\', '/', realpath(__DIR__ . '/..'));
$basePath    = '';
if ($docRoot !== false && $projectRoot !== false && str_starts_with($projectRoot, $docRoot)) {
    $basePath = substr($projectRoot, strlen($docRoot));
}
define('BASE_URL', rtrim($basePath, '/')); // e.g. "/Als FOUND" or "" if at web root


// ============================================================
// SECTION 7 — DATABASE CONNECTION
// Connects to the MySQL database using MySQLi.
// Database name: found_items_db
// Default XAMPP credentials: root / (no password)
// Change $host, $user, $pass, $db if your setup is different.
// ============================================================
$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'found_items_db';

$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
    error_log('DB connection failed: ' . mysqli_connect_error());
    die('Database connection failed. Please try again later.');
}
mysqli_set_charset($conn, 'utf8mb4'); // Use UTF-8 to support all characters


// ============================================================
// SECTION 8 — TIMEZONE
// Set to Asia/Colombo (Sri Lanka, UTC+5:30).
// Change this to your own timezone if needed.
// Full list: https://www.php.net/manual/en/timezones.php
// ============================================================
date_default_timezone_set('Asia/Colombo');


// ============================================================
// SECTION 9 — SESSION START
// Starts the PHP session so $_SESSION variables work across pages.
// Cookie settings: HttpOnly (no JS access), Lax SameSite (CSRF protection),
// lifetime=0 means the session cookie expires when the browser closes.
// ============================================================
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => false,  // Set to true if your site uses HTTPS
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}


// ============================================================
// SECTION 10 — CSRF PROTECTION FUNCTIONS
// CSRF (Cross-Site Request Forgery) protection prevents attackers
// from tricking users into submitting forms they didn't intend to.
//
// How it works:
//   1. csrf_token()  → generates a random token and stores it in $_SESSION
//   2. csrf_field()  → outputs a hidden <input> in every form
//   3. csrf_verify() → checks that the submitted token matches the session token
//   4. csrf_abort()  → stops execution with 403 if token is invalid
//
// Every POST form in this app uses csrf_field() and every POST
// handler calls csrf_verify() before doing anything.
// ============================================================
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="'
         . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function csrf_verify(): bool {
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function csrf_abort(): never {
    http_response_code(403);
    die('Invalid or missing CSRF token. Please go back and try again.');
}


// ============================================================
// SECTION 11 — IMAGE UPLOAD HELPER
// Called when a user uploads a photo for a found item.
// Validates the file, then saves it to the uploads/ folder.
//
// Checks performed:
//   - File must have uploaded without errors
//   - Max size: 5 MB
//   - Allowed extensions: jpg, jpeg, png, gif
//   - MIME type must match an image (prevents disguised executables)
//   - Must pass getimagesize() — confirms it is a real image
//
// Returns: the saved file path (e.g. "uploads/abc123_1700000000.jpg")
//          or empty string "" if upload failed/invalid
// ============================================================
function save_uploaded_image(array $file, string $upload_dir = 'uploads/'): string {
    if ($file['error'] !== UPLOAD_ERR_OK) return '';

    $max_size     = 5 * 1024 * 1024;  // 5 MB limit
    $allowed_ext  = ['jpg', 'jpeg', 'png', 'gif'];
    $allowed_mime = ['image/jpeg', 'image/png', 'image/gif'];

    if ($file['size'] > $max_size) return '';

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed_ext, true)) return '';

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!in_array($mime, $allowed_mime, true)) return '';

    if (!@getimagesize($file['tmp_name'])) return '';

    // Generate a random unique filename to avoid conflicts
    $new_name = bin2hex(random_bytes(8)) . '_' . time() . '.' . $ext;
    $dest     = rtrim($upload_dir, '/') . '/' . $new_name;

    if (!move_uploaded_file($file['tmp_name'], $dest)) return '';

    return $dest;
}


// ============================================================
// SECTION 12 — RATE LIMITING FUNCTIONS
// Prevents brute-force attacks on the login forms.
// Tracks how many times a specific action has been attempted
// within a time window using session variables.
//
// rate_limit_check($key, $limit, $window)
//   → Returns true if under the limit, false if blocked.
//   → Example: 5 attempts allowed per 300 seconds (5 minutes)
//
// rate_limit_remaining($key, $window)
//   → Returns how many seconds are left until the lockout resets.
//
// Used in: login.php, admin/admin_login.php
// ============================================================
function rate_limit_check(string $key, int $limit = 5, int $window = 300): bool {
    $now = time();
    $k   = 'rl_' . $key;

    if (!isset($_SESSION[$k])) {
        $_SESSION[$k] = ['count' => 0, 'start' => $now];
    }

    // Reset the counter if the time window has passed
    if ($now - $_SESSION[$k]['start'] > $window) {
        $_SESSION[$k] = ['count' => 0, 'start' => $now];
    }

    $_SESSION[$k]['count']++;
    return $_SESSION[$k]['count'] <= $limit;
}

function rate_limit_remaining(string $key, int $window = 300): int {
    $k = 'rl_' . $key;
    if (!isset($_SESSION[$k])) return $window;
    return max(0, $window - (time() - $_SESSION[$k]['start']));
}
