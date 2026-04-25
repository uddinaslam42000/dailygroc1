<?php
$_GET['action'] = 'add';
$_POST['pincode'] = '123456';
// Simulate admin session
session_start();
$_SESSION['admin_user'] = ['role' => 'admin', 'name' => 'Tester'];

// Capture output to see if there's any HTML
ob_start();
include 'admin/pincodes.php';
$output = ob_get_clean();

echo "Content-Type: " . implode(', ', headers_list()) . "\n";
echo "Body: \n" . $output . "\n";
