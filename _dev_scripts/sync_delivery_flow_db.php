<?php
require_once __DIR__ . '/includes/config.php';

try {
    // 1. Ensure dg_orders has all necessary statuses
    // Note: status enum was updated in sync_rider_db.php, but let's double check or add history table
    $pdo->exec("CREATE TABLE IF NOT EXISTS dg_order_status_history (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        status VARCHAR(50) NOT NULL,
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (order_id) REFERENCES dg_orders(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // 2. Add last_poll_at to riders to track if they are really active
    $stmt = $pdo->query("SHOW COLUMNS FROM dg_riders LIKE 'last_poll_at'");
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE dg_riders ADD COLUMN last_poll_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
    }

    echo "✅ Database updated for Order-to-Delivery flow.\n";
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
