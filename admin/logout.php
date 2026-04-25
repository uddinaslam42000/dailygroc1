<?php
session_start();
unset($_SESSION['admin_user']);
if (isset($_COOKIE['dg_admin_email'])) {
    setcookie('dg_admin_email', '', time() - 3600, "/");
}
header('Location: /admin/login.php');
exit;
?>
