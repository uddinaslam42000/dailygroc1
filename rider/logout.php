<?php
session_start();
// Mark rider as offline before logout
require_once __DIR__ . '/../includes/config.php';
if (isset($_SESSION['rider'])) {
    $stmt = $pdo->prepare("UPDATE dg_riders SET is_online = 0, session_token = NULL WHERE id = ?");
    $stmt->execute([$_SESSION['rider']['id']]);
}
unset($_SESSION['rider']);
if (isset($_COOKIE['dg_rider_email'])) {
    setcookie('dg_rider_email', '', time() - 3600, "/");
}
if (isset($_COOKIE['dg_rider_token'])) {
    setcookie('dg_rider_token', '', time() - 3600, "/");
}
header('Location: login.php');
exit;
