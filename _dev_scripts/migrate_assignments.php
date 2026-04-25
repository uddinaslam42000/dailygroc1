<?php
require_once __DIR__ . '/includes/config.php';

try {
    // 1. Update status ENUM in dg_orders to include 'arrived'
    $pdo->exec("ALTER TABLE dg_orders MODIFY COLUMN status ENUM('placed','assigned','packed','picked_up','on_way','arrived','delivered','cancelled') DEFAULT 'placed'");

    // 2. Add assignment timestamps to dg_orders
    $pdo->exec("ALTER TABLE dg_orders ADD COLUMN IF NOT EXISTS rider_assigned_at TIMESTAMP NULL DEFAULT NULL");
    $pdo->exec("ALTER TABLE dg_orders ADD COLUMN IF NOT EXISTS rider_accepted_at TIMESTAMP NULL DEFAULT NULL");
    
    // Add columns to riders to support strict availability checking correctly
    $stmt = $pdo->query("SHOW COLUMNS FROM dg_riders LIKE 'is_available'");
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE dg_riders ADD COLUMN is_available BOOLEAN DEFAULT TRUE");
    }

    // 3. Create order_assignment_log
    $pdo->exec("CREATE TABLE IF NOT EXISTS dg_order_assignment_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        entity_type ENUM('vendor', 'rider') NOT NULL,
        entity_id INT NOT NULL,
        action ENUM('notified', 'accepted', 'declined', 'timeout') NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (order_id) REFERENCES dg_orders(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    echo "✅ Schema updated successfully.\n";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
