<?php
require_once __DIR__ . '/includes/config.php';

try {
    // Check if rider_earnings exists
    $stmt = $pdo->query("DESCRIBE dg_orders");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('rider_earnings', $columns)) {
        echo "Column 'rider_earnings' missing. Adding it now...\n";
        $pdo->exec("ALTER TABLE dg_orders ADD COLUMN rider_earnings DECIMAL(10,2) DEFAULT 0.00");
        echo "Column 'rider_earnings' added successfully.\n";
    } else {
        echo "Column 'rider_earnings' already exists.\n";
    }
    
    // Check if rider_id exists (critical for the query)
    if (!in_array('rider_id', $columns)) {
        echo "Column 'rider_id' missing. Adding it now...\n";
        $pdo->exec("ALTER TABLE dg_orders ADD COLUMN rider_id INT DEFAULT NULL");
        echo "Column 'rider_id' added successfully.\n";
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
