<?php
require_once __DIR__ . '/../includes/config.php';
header('Content-Type: text/plain');
try {
    echo "CLEANING ORPHAN DATA FOR EXPORT...\n";
    $stmt = $pdo->exec("DELETE oi FROM dg_order_items oi LEFT JOIN dg_products p ON oi.product_id = p.id WHERE p.id IS NULL");
    echo "✅ Deleted $stmt orphan order items (no product).\n";
    $stmt = $pdo->exec("DELETE oi FROM dg_order_items oi LEFT JOIN dg_orders o ON oi.order_id = o.id WHERE o.id IS NULL");
    echo "✅ Deleted $stmt orphan order items (no order).\n";
    $stmt = $pdo->exec("DELETE r FROM dg_referral_rewards r LEFT JOIN dg_users u ON r.user_id = u.id WHERE u.id IS NULL");
    echo "✅ Deleted $stmt orphan referral rewards.\n";
    echo "\nYour database is now CLEAN and ready for Export/Import!\n";
} catch (PDOException $e) { echo "❌ ERROR: " . $e->getMessage() . "\n"; }
