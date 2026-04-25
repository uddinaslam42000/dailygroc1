<?php
require_once __DIR__ . '/includes/config.php';

try {
    // Disable foreign key checks to avoid issues with order items if any
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    // Truncate the products table
    $pdo->exec("TRUNCATE TABLE dg_products");
    
    // Re-enable foreign key checks
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    
    echo "SUCCESS: All products đã được xóa thành công (All products removed successfully).";
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
?>
