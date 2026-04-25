<?php
require_once __DIR__ . '/includes/config.php';

try {
    // 1. Create dg_riders table
    $pdo->exec("CREATE TABLE IF NOT EXISTS dg_riders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(150) NOT NULL UNIQUE,
        phone VARCHAR(20) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        vehicle_type VARCHAR(50) DEFAULT '',
        vehicle_number VARCHAR(50) DEFAULT '',
        vehicle_model VARCHAR(100) DEFAULT '',
        profile_photo VARCHAR(255) DEFAULT NULL,
        bank_name VARCHAR(100) DEFAULT '',
        account_number VARCHAR(50) DEFAULT '',
        ifsc_code VARCHAR(20) DEFAULT '',
        status ENUM('pending', 'approved', 'rejected', 'deactivated') DEFAULT 'pending',
        is_online TINYINT(1) DEFAULT 0,
        current_lat DECIMAL(10, 8) DEFAULT NULL,
        current_lng DECIMAL(11, 8) DEFAULT NULL,
        wallet_balance DECIMAL(10,2) DEFAULT 0.00,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // 2. Create dg_rider_documents table
    $pdo->exec("CREATE TABLE IF NOT EXISTS dg_rider_documents (
        id INT AUTO_INCREMENT PRIMARY KEY,
        rider_id INT NOT NULL,
        doc_type VARCHAR(50) NOT NULL, -- 'license', 'id_proof', 'vehicle_reg'
        file_path VARCHAR(255) NOT NULL,
        status ENUM('pending', 'verified', 'rejected') DEFAULT 'pending',
        rejection_reason TEXT DEFAULT NULL,
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (rider_id) REFERENCES dg_riders(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // 3. Create dg_rider_earnings table
    $pdo->exec("CREATE TABLE IF NOT EXISTS dg_rider_earnings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        rider_id INT NOT NULL,
        order_id INT NOT NULL,
        amount DECIMAL(10, 2) NOT NULL,
        type ENUM('delivery_fee', 'tip', 'incentive') DEFAULT 'delivery_fee',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (rider_id) REFERENCES dg_riders(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // 4. Update dg_orders table to include rider_id
    // First check if column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM dg_orders LIKE 'rider_id'");
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE dg_orders ADD COLUMN rider_id INT DEFAULT NULL AFTER user_id");
        $pdo->exec("ALTER TABLE dg_orders ADD CONSTRAINT fk_rider FOREIGN KEY (rider_id) REFERENCES dg_riders(id)");
    }

    // 5. Update dg_orders status ENUM if needed (already seems to have standard ones)
    // We'll use: placed, assigned, packed, picked_up, on_way, delivered, cancelled
    // Checking current status enum
    $stmt = $pdo->query("SHOW COLUMNS FROM dg_orders LIKE 'status'");
    $row = $stmt->fetch();
    $type = $row['Type']; // e.g. enum('placed','packed','on_way','delivered')
    
    // Update status to include more steps
    $pdo->exec("ALTER TABLE dg_orders MODIFY COLUMN status ENUM('placed', 'assigned', 'packed', 'picked_up', 'on_way', 'delivered', 'cancelled') DEFAULT 'placed'");

    echo "✅ Rider module tables created/updated successfully.\n";

} catch (PDOException $e) {
    die("❌ Setup failed: " . $e->getMessage());
}
