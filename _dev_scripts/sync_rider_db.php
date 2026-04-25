<?php
$servername = "127.0.0.1";
$username = "root";
$password = "";

// Database list to update
$databases = ["celerita_dailygroc", "dailygroc"];

foreach ($databases as $db) {
    try {
        $pdo = new PDO("mysql:host=$servername;dbname=$db;charset=utf8mb4", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        echo "✅ Connected to Database `$db` successfully.\n";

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
            document_type VARCHAR(50) NOT NULL, 
            document_path VARCHAR(255) NOT NULL,
            verified TINYINT(1) DEFAULT 0,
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
        $stmt = $pdo->query("SHOW COLUMNS FROM dg_orders LIKE 'rider_id'");
        if (!$stmt->fetch()) {
            $pdo->exec("ALTER TABLE dg_orders ADD COLUMN rider_id INT DEFAULT NULL AFTER user_id");
            $pdo->exec("ALTER TABLE dg_orders ADD CONSTRAINT fk_rider_$db FOREIGN KEY (rider_id) REFERENCES dg_riders(id)");
        }

        // 5. Update dg_orders status ENUM
        $pdo->exec("ALTER TABLE dg_orders MODIFY COLUMN status ENUM('placed', 'assigned', 'packed', 'picked_up', 'on_way', 'delivered', 'cancelled') DEFAULT 'placed'");

        echo "🚀 Database `$db` updated with Rider Module tables.\n";

    } catch (PDOException $e) {
        echo "❌ Update failed for `$db`: " . $e->getMessage() . "\n";
    }
}
