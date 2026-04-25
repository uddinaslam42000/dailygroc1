<?php
require_once __DIR__ . '/includes/config.php';

try {
    // Drop the old incorrectly named table if it exists
    $pdo->exec("DROP TABLE IF EXISTS dg_rider_documents");
    
    // Recreate with correct columns
    $pdo->exec("CREATE TABLE dg_rider_documents (
        id INT AUTO_INCREMENT PRIMARY KEY,
        rider_id INT NOT NULL,
        doc_type VARCHAR(50) NOT NULL,
        file_path VARCHAR(255) NOT NULL,
        status ENUM('pending', 'verified', 'rejected') DEFAULT 'pending',
        rejection_reason TEXT DEFAULT NULL,
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (rider_id) REFERENCES dg_riders(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Also ensure dg_riders has 'password' instead of 'password_hash' and has 'account_holder'
    $stmt = $pdo->query("SHOW COLUMNS FROM dg_riders LIKE 'password_hash'");
    if ($stmt->fetch()) {
        $pdo->exec("ALTER TABLE dg_riders CHANGE password_hash password VARCHAR(255) NOT NULL");
    }
    
    $stmt = $pdo->query("SHOW COLUMNS FROM dg_riders LIKE 'account_holder'");
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE dg_riders ADD COLUMN account_holder VARCHAR(100) DEFAULT NULL AFTER vehicle_model");
    }

    echo "✅ Database schema synchronized.\n";

} catch (PDOException $e) {
    die("❌ Migration failed: " . $e->getMessage());
}
