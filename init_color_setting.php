<?php
require 'includes/config.php';
try {
    $stmt = $pdo->prepare("INSERT IGNORE INTO dg_settings (setting_key, setting_value) VALUES ('primary_color', '#10b981')");
    $stmt->execute();
    echo "Ensured primary_color exists in dg_settings.";
} catch(Exception $e) { echo $e->getMessage(); }
