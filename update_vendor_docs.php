<?php
require_once __DIR__ . '/includes/config.php';

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS dg_vendor_documents (
        id INT AUTO_INCREMENT PRIMARY KEY,
        vendor_id INT NOT NULL,
        doc_type VARCHAR(50) NOT NULL, -- 'shop_license', 'trade_license', 'id_card', 'aadhar_card', 'pharmacy_license'
        file_path VARCHAR(255) NOT NULL,
        status ENUM('pending', 'verified', 'rejected') DEFAULT 'pending',
        rejection_reason TEXT DEFAULT NULL,
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX(vendor_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    echo "✅ Vendor documents table created successfully.\n";

} catch (PDOException $e) {
    die("❌ Error updating database: " . $e->getMessage());
}
?>
