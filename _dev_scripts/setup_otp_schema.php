<?php
require_once __DIR__ . '/../includes/config.php';

try {
    // 1. Add is_verified and otp_code columns to dg_users
    $pdo->exec("ALTER TABLE `dg_users` 
                ADD COLUMN `is_verified` tinyint(1) DEFAULT 0,
                ADD COLUMN `otp_code` varchar(6) DEFAULT NULL,
                ADD COLUMN `otp_expiry` timestamp NULL DEFAULT NULL;");

    echo "✅ Success: is_verified and otp columns added to dg_users.\n";
} catch (PDOException $e) {
    // Check if columns already exist to avoid crashing
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "ℹ️ Info: Columns already exist. Skipping.\n";
    } else {
        echo "❌ Error: " . $e->getMessage() . "\n";
    }
}
