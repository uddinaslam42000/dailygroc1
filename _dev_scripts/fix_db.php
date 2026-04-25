<?php
require_once __DIR__ . '/includes/config.php';
try {
    $pdo->exec("ALTER TABLE dg_rider_withdrawals ADD COLUMN transaction_ref VARCHAR(100) DEFAULT NULL AFTER amount");
    echo "Column added successfully.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
