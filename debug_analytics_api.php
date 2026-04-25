<?php
require 'e:\final23\Daily Groc\includes\config.php';
// Skip auth check for debugging
$_SESSION['admin_user'] = ['role' => 'admin', 'name' => 'Debug'];
require 'admin/api/analytics.php';
