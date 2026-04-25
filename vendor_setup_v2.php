<?php
require_once __DIR__ . '/includes/config.php';

echo "Starting Vendor Panel Database Setup...\n";

try {
    // 1. Ensure dg_vendors has updated columns
    $pdo->exec("ALTER TABLE dg_vendors ADD COLUMN IF NOT EXISTS shop_name VARCHAR(255) AFTER id");
    $pdo->exec("ALTER TABLE dg_vendors ADD COLUMN IF NOT EXISTS wallet_balance DECIMAL(10,2) DEFAULT 0.00");
    $pdo->exec("ALTER TABLE dg_vendors ADD COLUMN IF NOT EXISTS verification_status ENUM('unverified', 'pending', 'verified') DEFAULT 'unverified'");
    $pdo->exec("ALTER TABLE dg_vendors ADD COLUMN IF NOT EXISTS status ENUM('pending', 'approved', 'rejected') DEFAULT 'approved'");
    $pdo->exec("ALTER TABLE dg_vendors ADD COLUMN IF NOT EXISTS session_token VARCHAR(255) NULL");
    
    // 2. Ensure dg_vendor_documents exists with correct structure
    $pdo->exec("CREATE TABLE IF NOT EXISTS dg_vendor_documents (
        id INT AUTO_INCREMENT PRIMARY KEY,
        vendor_id INT NOT NULL,
        doc_type VARCHAR(100) NOT NULL,
        file_path VARCHAR(255) NOT NULL,
        status ENUM('pending', 'verified', 'rejected') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // 3. Ensure dg_vendor_earnings exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS dg_vendor_earnings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        vendor_id INT NOT NULL,
        order_id INT NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        commission DECIMAL(10,2) NOT NULL,
        net_earned DECIMAL(10,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // 4. Ensure dg_vendor_withdrawals exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS dg_vendor_withdrawals (
        id INT AUTO_INCREMENT PRIMARY KEY,
        vendor_id INT NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        status ENUM('PENDING', 'COMPLETED', 'CANCELLED') DEFAULT 'PENDING',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // 5. Seed Demo Vendor if not exists
    $stmt = $pdo->prepare("SELECT id FROM dg_vendors WHERE email = ?");
    $stmt->execute(['vendor@dailygroc.com']);
    $vendorId = $stmt->fetchColumn();

    if (!$vendorId) {
        $passHash = password_hash('vendor123', PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO dg_vendors (shop_name, email, password_hash, status, wallet_balance) VALUES (?, ?, ?, 'approved', ?)")
            ->execute(['Daily Fresh Mart', 'vendor@dailygroc.com', $passHash, 850.00]);
        $vendorId = $pdo->lastInsertId();
        echo "Created Demo Vendor ID: $vendorId\n";
    } else {
        $pdo->prepare("UPDATE dg_vendors SET wallet_balance = 850.00, status = 'approved' WHERE id = ?")->execute([$vendorId]);
        echo "Updated existing Demo Vendor ID: $vendorId\n";
    }

    // 6. Seed Demo Documents
    $pdo->prepare("DELETE FROM dg_vendor_documents WHERE vendor_id = ?")->execute([$vendorId]);
    $docs = [
        ['Shop License', 'license.jpg', 'verified'],
        ['Aadhar Card', 'aadhar.jpg', 'verified'],
        ['Trade License', 'trade.jpg', 'pending'],
        ['Voter ID', 'voter.jpg', 'pending']
    ];
    foreach($docs as $d) {
        $pdo->prepare("INSERT INTO dg_vendor_documents (vendor_id, doc_type, file_path, status) VALUES (?, ?, ?, ?)")
            ->execute([$vendorId, $d[0], $d[1], $d[2]]);
    }

    // 7. Seed Demo Products for this Vendor
    $pdo->prepare("UPDATE dg_products SET vendor_id = ? LIMIT 3")->execute([$vendorId]);

    // 8. Seed Demo Orders
    // We'll verify if test orders exist and link them to vendor or create new ones
    // For simplicity in this demo, let's just make sure there are some orders.
    
    echo "Database setup completed successfully.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
