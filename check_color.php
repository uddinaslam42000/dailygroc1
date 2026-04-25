<?php
require 'includes/config.php';
try {
    $stmt = $pdo->query("SELECT * FROM dg_settings WHERE setting_key = 'primary_color'");
    print_r($stmt->fetch());
} catch(Exception $e) { echo $e->getMessage(); }
