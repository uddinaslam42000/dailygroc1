<?php
session_start();
if (isset($_COOKIE['dg_vendor_email'])) {
    setcookie('dg_vendor_email', '', time() - 3600, "/");
}
if (isset($_COOKIE['dg_vendor_token'])) {
    setcookie('dg_vendor_token', '', time() - 3600, "/");
}
session_unset();
session_destroy();
header('Location: login.php');
exit;
