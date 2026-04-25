<?php
require_once __DIR__ . '/includes/config.php';

echo "Patching dg_vendor_withdrawals for Admin functionality...\n";

try {
    $pdo->exec("ALTER TABLE dg_vendor_withdrawals 
        ADD COLUMN IF NOT EXISTS transaction_id VARCHAR(100) DEFAULT '',
        ADD COLUMN IF NOT EXISTS payout_date DATETIME DEFAULT NULL");
    
    echo "Columns added to dg_vendor_withdrawals successfully.\n";
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Columns already exist.\n";
    } else {
        echo "Error: " . $e->getMessage() . "\n";
    }
}
