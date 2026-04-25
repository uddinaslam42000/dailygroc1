<?php
require_once __DIR__ . '/includes/config.php';

echo "### DG_ORDERS COLUMNS ###\n";
try {
    $stmt = $pdo->query("DESCRIBE dg_orders");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch(Exception $e) { echo $e->getMessage() . "\n"; }

echo "\n### DG_VENDORS COLUMNS ###\n";
try {
    $stmt = $pdo->query("DESCRIBE dg_vendors");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch(Exception $e) { echo $e->getMessage() . "\n"; }

echo "\n### DG_VENDOR_EARNINGS COLUMNS ###\n";
try {
    $stmt = $pdo->query("DESCRIBE dg_vendor_earnings");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch(Exception $e) { echo $e->getMessage() . "\n"; }
