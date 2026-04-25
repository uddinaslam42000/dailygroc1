<?php
require_once __DIR__ . '/includes/config.php';

echo "Patching Database for Multi-Image Support and Product Granularity...\n";

try {
    // 1. Create Product Gallery Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS dg_product_images (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT NOT NULL,
        image_path VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // 2. Clear old test script
    if(file_exists('list_tables.php')) unlink('list_tables.php');
    if(file_exists('dump_db_products.php')) unlink('dump_db_products.php');
    
    echo "Gallery table initialized.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
