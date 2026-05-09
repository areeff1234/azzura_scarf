<?php
// ============================================
// Azzura Scarf - Database Configuration
// ============================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'azzura_scarf');
define('DB_CHARSET', 'utf8mb4');

// App Configuration
define('APP_NAME', 'Azzura Scarf');

// Auto-detect APP_URL based on actual folder name
$_protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$_host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_script   = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$_parts    = explode('/', ltrim($_script, '/'));
$_folder   = (count($_parts) > 1 && strpos($_parts[0], '.php') === false) ? '/' . $_parts[0] : '';
define('APP_URL', $_protocol . '://' . $_host . $_folder);

define('APP_VERSION', '1.0.0');

// Currency
define('CURRENCY', 'Rp');
define('CURRENCY_CODE', 'IDR');

// Upload paths
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('UPLOAD_URL', APP_URL . '/uploads/');

// Shipping cost (flat rate)
define('SHIPPING_COST', 15000);
define('FREE_SHIPPING_MIN', 300000);

// Pagination
define('PRODUCTS_PER_PAGE', 12);

// Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die('<div style="padding:20px;background:#fff3cd;border:1px solid #ffc107;border-radius:8px;margin:20px;">
                <h3>⚠️ Database Connection Error</h3>
                <p>Could not connect to database. Please check your configuration.</p>
                <small>' . $e->getMessage() . '</small>
            </div>');
        }
    }
    return $pdo;
}

// Helper Functions
function formatPrice($price) {
    return CURRENCY . ' ' . number_format($price, 0, ',', '.');
}

function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function redirect($url) {
    header("Location: " . APP_URL . $url);
    exit;
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function getCurrentUser() {
    if (!isLoggedIn()) return null;
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

function getCartCount() {
    $db = getDB();
    if (isLoggedIn()) {
        $stmt = $db->prepare("SELECT SUM(quantity) FROM cart WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
    } else {
        $stmt = $db->prepare("SELECT SUM(quantity) FROM cart WHERE session_id = ?");
        $stmt->execute([session_id()]);
    }
    return (int)$stmt->fetchColumn();
}

function generateOrderNumber() {
    return 'AZR-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}

function slugify($text) {
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    return trim($text, '-');
}

function getProductImage($image) {
    if ($image && file_exists(UPLOAD_DIR . 'products/' . $image)) {
        return UPLOAD_URL . 'products/' . $image;
    }
    return APP_URL . '/assets/images/no-product.png';
}

function getUserAvatar($avatar, $name = 'U') {
    if ($avatar && file_exists(UPLOAD_DIR . 'avatars/' . $avatar)) {
        return UPLOAD_URL . 'avatars/' . $avatar;
    }
    return null; // null = tampilkan initials
}

function getUserInitials($name) {
    $parts = explode(' ', trim($name));
    $initials = strtoupper(substr($parts[0], 0, 1));
    if (count($parts) > 1) $initials .= strtoupper(substr(end($parts), 0, 1));
    return $initials;
}

function flashMessage($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function displayFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        $icons = ['success' => '✓', 'danger' => '✕', 'warning' => '⚠', 'info' => 'ℹ'];
        $icon = $icons[$flash['type']] ?? 'ℹ';
        echo '<div class="alert alert-' . $flash['type'] . ' alert-dismissible fade show" role="alert">
            <span class="me-2">' . $icon . '</span>' . $flash['message'] . '
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>';
    }
}
