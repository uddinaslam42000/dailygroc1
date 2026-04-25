<?php
// Session Configuration for Long-term Login
$session_lifetime = 86400 * 365; // 1 year
ini_set('session.gc_maxlifetime', $session_lifetime);
ini_set('session.cookie_lifetime', $session_lifetime);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params($session_lifetime, '/');
    session_start();
}
date_default_timezone_set('Asia/Kolkata');
require_once __DIR__ . '/lang.php';

// Handle Language Switch (Skip if CLI)
if (php_sapi_name() !== 'cli' && isset($_GET['lang'])) {
    $_SESSION['lang'] = $_GET['lang'];
    header('Location: ' . strtok($_SERVER['REQUEST_URI'] ?? '/', '?'));
    exit;
}

// Environment Detection
$is_localhost = (php_sapi_name() === 'cli') || in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1']) || ($_SERVER['HTTP_HOST'] ?? '') === 'localhost' || strpos($_SERVER['HTTP_HOST'] ?? '', '192.168.') !== false;

if ($is_localhost) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

if ($is_localhost) {
    // Local Hosting Configuration
    $servername = "localhost";
    $username   = "root";     
    $password   = "";         
    $database   = "celerita_dailygroc";
    
    // Dynamic BASE_URL for local hosting (handles XAMPP subdirectories and Built-in Server)
    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://";
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    
    // Dynamic BASE_URL using server parameters or hardcode it since we know the path.
    // The safest dynamic way is to strip the file from SCRIPT_NAME exactly where config is, or just hardcode for XAMPP.
    // Given the known structure, we can safely find '/final23/dailygroc/' or fallback to root:
    $script_name = $_SERVER['SCRIPT_NAME'] ?? '';
    if (strpos($script_name, '/final23/dailygroc') !== false) {
        $dir = '/final23/dailygroc/';
    } else {
        $dir = '/'; // fallback
    }
    
    $base_url = $protocol . $host . $dir;

} else {
    // Production Hosting Configuration (Update these when you upload to your server)
  $servername = "localhost"; 
$username   = "celerita_barpeta"; // Your server DB username
$password   = "Aslam42@"; // Your server DB password
$database   = "celerita_barpeta"; // Your server DB name
$base_url   = "https://dailygroc.com/"; // Your live site URL
}

if (!defined('BASE_URL')) {
    define('BASE_URL', $base_url);
}

// Google Auth Configuration
if (!defined('GOOGLE_CLIENT_ID')) {
    define('GOOGLE_CLIENT_ID', $db_settings['google_client_id'] ?? 'YOUR_CLIENT_ID_HERE.apps.googleusercontent.com');
}

try {
    $pdo = new PDO(
        "mysql:host=$servername;dbname=$database;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+05:30'"
        ]
    );
} catch (PDOException $e) {
    if ($is_localhost) {
        die("Database connection failed: " . $e->getMessage());
    } else {
        die("Oops! Something went wrong while connecting to our database. Our team has been notified. Please try again in a few minutes.");
    }
}

// Fetch System Settings
$db_settings = [];
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM dg_settings");
    $db_settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (Exception $e) { /* Table might not exist yet */ }

// Restore session if remember cookie exists
if (!isset($_SESSION['user']) && isset($_COOKIE['dg_user_email']) && isset($_COOKIE['dg_remember_token'])) {
    $stmt = $pdo->prepare("SELECT * FROM dg_users WHERE email = ? AND session_token = ?");
    $stmt->execute([$_COOKIE['dg_user_email'], $_COOKIE['dg_remember_token']]);
    $user = $stmt->fetch();
    if ($user) {
        unset($user['password_hash']);
        $_SESSION['user'] = $user;
    } else {
        // Token mismatch or user deleted - clear invalid cookies
        setcookie('dg_user_email', '', time() - 3600, "/");
        setcookie('dg_remember_token', '', time() - 3600, "/");
    }
}

// Single Device Login Check
if (isset($_SESSION['user']) && php_sapi_name() !== 'cli') {
    $stmt = $pdo->prepare("SELECT session_token FROM dg_users WHERE id = ?");
    $stmt->execute([$_SESSION['user']['id']]);
    $current_db_token = $stmt->fetchColumn();

    if ($current_db_token && (!isset($_SESSION['user']['session_token']) || $_SESSION['user']['session_token'] !== $current_db_token)) {
        // Token mismatch or not set in session - Logout this session
        session_destroy();
        if (isset($_COOKIE['dg_user_email'])) {
            setcookie('dg_user_email', '', time() - 3600, "/");
        }
        if (isset($_COOKIE['dg_remember_token'])) {
            setcookie('dg_remember_token', '', time() - 3600, "/");
        }
        header('Location: ' . BASE_URL . 'auth.php?view=login&msg=new_login_detected');
        exit;
    }
}

// Rider Single Device Check
if (isset($_SESSION['rider']) && php_sapi_name() !== 'cli') {
    $stmt = $pdo->prepare("SELECT session_token FROM dg_riders WHERE id = ?");
    $stmt->execute([$_SESSION['rider']['id']]);
    $current_db_token = $stmt->fetchColumn();

    if ($current_db_token && (!isset($_SESSION['rider']['session_token']) || $_SESSION['rider']['session_token'] !== $current_db_token)) {
        session_destroy();
        if (isset($_COOKIE['dg_rider_email'])) {
            setcookie('dg_rider_email', '', time() - 3600, "/");
        }
        if (isset($_COOKIE['dg_rider_token'])) {
            setcookie('dg_rider_token', '', time() - 3600, "/");
        }
        header('Location: ' . BASE_URL . 'rider/login.php?msg=new_login_detected');
        exit;
    }
}

// Restore rider session if remember cookie exists
if (!isset($_SESSION['rider']) && isset($_COOKIE['dg_rider_email']) && isset($_COOKIE['dg_rider_token'])) {
    $stmt = $pdo->prepare("SELECT * FROM dg_riders WHERE email = ? AND session_token = ? AND status = 'approved'");
    $stmt->execute([$_COOKIE['dg_rider_email'], $_COOKIE['dg_rider_token']]);
    $rider = $stmt->fetch();
    if ($rider) {
        $_SESSION['rider'] = $rider;
    } else {
        setcookie('dg_rider_email', '', time() - 3600, "/");
        setcookie('dg_rider_token', '', time() - 3600, "/");
    }
}
if (isset($_SESSION['vendor']) && php_sapi_name() !== 'cli') {
    $stmt = $pdo->prepare("SELECT session_token FROM dg_vendors WHERE id = ?");
    $stmt->execute([$_SESSION['vendor']['id']]);
    $current_db_token = $stmt->fetchColumn();

    if ($current_db_token && (!isset($_SESSION['vendor']['session_token']) || $_SESSION['vendor']['session_token'] !== $current_db_token)) {
        session_destroy();
        if (isset($_COOKIE['dg_vendor_email'])) {
            setcookie('dg_vendor_email', '', time() - 3600, "/");
        }
        if (isset($_COOKIE['dg_vendor_token'])) {
            setcookie('dg_vendor_token', '', time() - 3600, "/");
        }
        header('Location: ' . BASE_URL . 'vendor/login.php?msg=new_login_detected');
        exit;
    }
}

// Restore vendor session if remember cookie exists
if (!isset($_SESSION['vendor']) && isset($_COOKIE['dg_vendor_email']) && isset($_COOKIE['dg_vendor_token'])) {
    $stmt = $pdo->prepare("SELECT * FROM dg_vendors WHERE email = ? AND session_token = ? AND status = 'approved'");
    $stmt->execute([$_COOKIE['dg_vendor_email'], $_COOKIE['dg_vendor_token']]);
    $vendor = $stmt->fetch();
    if ($vendor) {
        unset($vendor['password_hash']);
        $_SESSION['vendor'] = $vendor;
    } else {
        setcookie('dg_vendor_email', '', time() - 3600, "/");
        setcookie('dg_vendor_token', '', time() - 3600, "/");
    }
}

// Restore admin session if remember cookie exists
if (!isset($_SESSION['admin_user']) && isset($_COOKIE['dg_admin_email'])) {
    $stmt = $pdo->prepare("SELECT * FROM dg_users WHERE email = ? AND role = 'admin'");
    $stmt->execute([$_COOKIE['dg_admin_email']]);
    $admin = $stmt->fetch();
    if ($admin) {
        unset($admin['password_hash']);
        $_SESSION['admin_user'] = $admin;
    }
}

// Helper: get cart count
function getCartCount() {
    return isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'quantity')) : 0;
}

// Helper: get wishlist IDs
function getWishlistIds($pdo) {
    if (!isset($_SESSION['user'])) return [];
    $stmt = $pdo->prepare("SELECT product_id FROM dg_wishlist WHERE user_id = ?");
    $stmt->execute([$_SESSION['user']['id']]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Helper: get cart items with product details
function getCartItems($pdo) {
    if (empty($_SESSION['cart'])) return [];
    $items = [];
    foreach ($_SESSION['cart'] as $id => $cartItem) {
        $stmt = $pdo->prepare("SELECT * FROM dg_products WHERE id = ?");
        $stmt->execute([$id]);
        $product = $stmt->fetch();
        if ($product) {
            $product['quantity'] = $cartItem['quantity'];
            $items[] = $product;
        }
    }
    return $items;
}
