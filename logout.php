<?php
require_once __DIR__ . '/includes/config.php';

// Clear all session variables
$_SESSION = array();

// If it's desired to kill the session, also delete the session cookie.
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Clear persistence cookies
if (isset($_COOKIE['dg_user_email'])) {
    setcookie('dg_user_email', '', time() - 3600, "/");
}
if (isset($_COOKIE['dg_remember_token'])) {
    setcookie('dg_remember_token', '', time() - 3600, "/");
}

// Finally, destroy the session.
session_destroy();

// Check if it's an AJAX request (fetch/xhr)
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest' || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)) {
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Logged out successfully']);
    exit;
}

// Default redirect to home
header("Location: index.php");
exit;
?>
