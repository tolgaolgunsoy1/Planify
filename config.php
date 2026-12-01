<?php
// config.php - Database connection and application settings
// All database connections and settings are in this file only

// Database credentials
define('DB_HOST', 'sql211.infinityfree.com');
define('DB_NAME', 'if0_43587436_if0_43587436_planify');
define('DB_USER', 'if0_43587436');
define('DB_PASS', 'BbmL6MBlyvVY6JG');

// Application settings
define('APP_NAME', 'Planify');

// Auto-detect base URL for flexible localhost / folder setups
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
// Base URL path
$basePath = rtrim($scriptDir, '/');
if (empty($basePath) || $basePath === '.') {
    $basePath = '';
}
define('BASE_PATH', $basePath);
define('APP_URL', rtrim($protocol . $host . $basePath, '/') . '/');
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('MAX_UPLOAD_SIZE', 1048576); // 1 MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'webp']);

// Otomatik uploads dizini oluştur
if (!is_dir(UPLOAD_DIR)) {
    @mkdir(UPLOAD_DIR, 0777, true);
}

// Start session
session_name('PLANIFY_SESSION');
session_set_cookie_params([
    'lifetime' => 3600 * 8, // 8 hours
    'path' => '/',
    'domain' => '',
    'secure' => false, // set true if using HTTPS
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

// Database connection using PDO
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Helper function to sanitize input
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

// Helper function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Helper function to check if user is admin
function isAdmin() {
    return isLoggedIn() && $_SESSION['user_role'] === 'admin';
}

// Helper function to redirect
function redirect($url) {
    header("Location: " . $url);
    exit;
}

// Helper function to flash message
function setFlash($message, $type = 'info') {
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}