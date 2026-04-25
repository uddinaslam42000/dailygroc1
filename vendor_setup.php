<?php
require_once __DIR__ . '/includes/config.php';

try {
    // 1. Create dg_vendors table
    $pdo->exec("CREATE TABLE IF NOT EXISTS dg_vendors (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(150) NOT NULL UNIQUE,
        phone VARCHAR(20) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        shop_name VARCHAR(150) NOT NULL,
        shop_address TEXT DEFAULT NULL,
        shop_logo VARCHAR(255) DEFAULT NULL,
        wallet_balance DECIMAL(10,2) DEFAULT 0.00,
        status ENUM('pending', 'approved', 'rejected', 'blocked') DEFAULT 'pending',
        session_token VARCHAR(255) DEFAULT NULL,
        commission_rate DECIMAL(5,2) DEFAULT 10.00,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // 2. Add vendor_id to dg_products
    $stmt = $pdo->query("SHOW COLUMNS FROM dg_products LIKE 'vendor_id'");
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE dg_products ADD COLUMN vendor_id INT DEFAULT 0 AFTER category_id");
        $pdo->exec("ALTER TABLE dg_products ADD INDEX (vendor_id)");
    }

    // 3. Add vendor_id to dg_order_items
    $stmt = $pdo->query("SHOW COLUMNS FROM dg_order_items LIKE 'vendor_id'");
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE dg_order_items ADD COLUMN vendor_id INT DEFAULT 0 AFTER product_id");
        $pdo->exec("ALTER TABLE dg_order_items ADD INDEX (vendor_id)");
    }

    // 4. Create dg_vendor_earnings table
    $pdo->exec("CREATE TABLE IF NOT EXISTS dg_vendor_earnings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        vendor_id INT NOT NULL,
        order_id INT NOT NULL,
        order_item_id INT NOT NULL,
        gross_amount DECIMAL(10,2) NOT NULL,
        commission_amount DECIMAL(10,2) NOT NULL,
        net_amount DECIMAL(10,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX(vendor_id),
        INDEX(order_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // 5. Create dg_vendor_withdrawals table
    $pdo->exec("CREATE TABLE IF NOT EXISTS dg_vendor_withdrawals (
        id INT AUTO_INCREMENT PRIMARY KEY,
        vendor_id INT NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        status ENUM('pending', 'approved', 'paid', 'rejected') DEFAULT 'pending',
        payment_method VARCHAR(100) DEFAULT NULL,
        transaction_id VARCHAR(100) DEFAULT NULL,
        request_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        payout_date DATETIME DEFAULT NULL,
        INDEX(vendor_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // 6. Ensure dg_users has role column (if not already there)
    $stmt = $pdo->query("SHOW COLUMNS FROM dg_users LIKE 'role'");
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE dg_users ADD COLUMN role VARCHAR(20) DEFAULT 'user' AFTER password_hash");
    }

    echo "✅ Vendor system tables created/updated successfully.\n";

} catch (PDOException $e) {
    die("❌ Setup failed: " . $e->getMessage());
}
?>
