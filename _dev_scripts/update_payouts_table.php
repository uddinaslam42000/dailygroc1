<?php
require_once __DIR__ . '/includes/config.php';

try {
    // 1. Create dg_rider_withdrawals table
    $pdo->exec("CREATE TABLE IF NOT EXISTS dg_rider_withdrawals (
        id INT AUTO_INCREMENT PRIMARY KEY,
        rider_id INT NOT NULL,
        amount DECIMAL(10, 2) NOT NULL,
        status ENUM('pending', 'processed', 'failed', 'cancelled') DEFAULT 'pending',
        requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        processed_at TIMESTAMP NULL,
        FOREIGN KEY (rider_id) REFERENCES dg_riders(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    echo "✅ dg_rider_withdrawals table created successfully.\n";

} catch (PDOException $e) {
    die("❌ Setup failed: " . $e->getMessage());
}
