<?php
require 'includes/config.php';
try {
    $pdo->exec("ALTER TABLE dg_orders ADD COLUMN lat DECIMAL(10,8) NULL");
    $pdo->exec("ALTER TABLE dg_orders ADD COLUMN lng DECIMAL(11,8) NULL");
    echo "Columns added successfully.\n";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Columns already exist.\n";
    } else {
        echo "Error: " . $e->getMessage() . "\n";
    }
}
