<?php
require_once __DIR__ . '/includes/config.php';

try {
    $pdo->exec("ALTER TABLE dg_categories ADD COLUMN IF NOT EXISTS parent_id INT DEFAULT 0 AFTER slug");
    $pdo->exec("ALTER TABLE dg_categories ADD COLUMN IF NOT EXISTS description TEXT AFTER image");
    $pdo->exec("ALTER TABLE dg_categories ADD COLUMN IF NOT EXISTS status ENUM('active', 'inactive') DEFAULT 'active' AFTER description");
    
    echo "✅ dg_categories table updated successfully!\n";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), "Duplicate column") !== false) {
        echo "ℹ️ Columns already exist.\n";
    } else {
        echo "❌ Error: " . $e->getMessage() . "\n";
    }
}
