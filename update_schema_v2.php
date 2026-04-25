<?php
require_once __DIR__ . '/includes/config.php';

try {
    $pdo->exec("ALTER TABLE dg_addresses ADD COLUMN phone VARCHAR(20) NULL");
    $pdo->exec("ALTER TABLE dg_addresses ADD COLUMN alt_phone VARCHAR(20) NULL");
    echo "Columns phone and alt_phone added successfully to dg_addresses.";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Columns phone and alt_phone already exist.";
    } else {
        echo "Error: " . $e->getMessage();
    }
}
?>
