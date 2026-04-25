<?php
require_once __DIR__ . '/includes/config.php';

try {
    $pdo->exec("ALTER TABLE dg_addresses ADD COLUMN lat DECIMAL(10,8) NULL");
    $pdo->exec("ALTER TABLE dg_addresses ADD COLUMN lng DECIMAL(11,8) NULL");
    echo "Columns lat and lng added successfully to dg_addresses.";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Columns lat and lng already exist.";
    } else {
        echo "Error: " . $e->getMessage();
    }
}
?>
