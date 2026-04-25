<?php
require_once __DIR__ . '/includes/config.php';

try {
    $pdo->exec("ALTER TABLE dg_orders ADD COLUMN lat DECIMAL(10,8) NULL");
    $pdo->exec("ALTER TABLE dg_orders ADD COLUMN lng DECIMAL(11,8) NULL");
    $pdo->exec("ALTER TABLE dg_orders ADD COLUMN contact_phone VARCHAR(20) NULL");
    echo "Columns lat, lng, and contact_phone added successfully to dg_orders.";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Columns already exist in dg_orders.";
    } else {
        echo "Error: " . $e->getMessage();
    }
}
?>
