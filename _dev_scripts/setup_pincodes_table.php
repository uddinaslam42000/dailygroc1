<?php
require_once __DIR__ . '/../includes/config.php';

try {
    // 1. Create dg_pincodes table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `dg_pincodes` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `pincode` varchar(10) NOT NULL,
        `status` enum('active','inactive') DEFAULT 'active',
        `created_at` timestamp DEFAULT current_timestamp(),
        PRIMARY KEY (`id`),
        UNIQUE KEY `pincode` (`pincode`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 2. Insert some default serviceable pincodes (Example Bangalore)
    // You can add more later via admin panel
    $pincodes = ['560034', '560038', '560047', '560102'];
    $stmt = $pdo->prepare("INSERT IGNORE INTO dg_pincodes (pincode, status) VALUES (?, 'active')");
    foreach ($pincodes as $pin) {
        $stmt->execute([$pin]);
    }

    echo "✅ Success: dg_pincodes table created and seeded with default values.\n";
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
