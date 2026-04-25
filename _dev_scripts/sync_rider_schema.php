<?php
require_once __DIR__ . '/includes/config.php';

// Define required tables if not exist
$queries = [
    "CREATE TABLE IF NOT EXISTS dg_rider_documents (
        id INT AUTO_INCREMENT PRIMARY KEY,
        rider_id INT NOT NULL,
        doc_type VARCHAR(50) NOT NULL,
        file_path VARCHAR(255) NOT NULL,
        status ENUM('pending', 'verified', 'rejected') DEFAULT 'pending',
        rejection_reason TEXT,
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )",
    "ALTER TABLE dg_riders 
        ADD COLUMN IF NOT EXISTS vehicle_type VARCHAR(50),
        ADD COLUMN IF NOT EXISTS vehicle_number VARCHAR(50),
        ADD COLUMN IF NOT EXISTS vehicle_model VARCHAR(50),
        ADD COLUMN IF NOT EXISTS bank_name VARCHAR(100),
        ADD COLUMN IF NOT EXISTS account_number VARCHAR(50),
        ADD COLUMN IF NOT EXISTS ifsc_code VARCHAR(20),
        ADD COLUMN IF NOT EXISTS account_holder VARCHAR(100),
        ADD COLUMN IF NOT EXISTS profile_photo VARCHAR(255)"
];

foreach ($queries as $q) {
    try {
        $pdo->exec($q);
        echo "Executed: " . substr($q, 0, 50) . "...\n";
    } catch (PDOException $e) {
        echo "Error: " . $e->getMessage() . "\n";
    }
}
echo "Schema sync complete.";
