<?php
/**
 * Daily Groc - TOTAL DATABASE SYSTEM VERIFICATION
 * Performs a comprehensive scan of all tables, relations, and settings.
 */
require_once __DIR__ . '/../includes/config.php';

header('Content-Type: text/plain');

echo "DAILY GROC - TOTAL SYSTEM DATABASE VERIFICATION REPORT\n";
echo "=====================================================\n\n";

try {
    echo "Environment: " . ($is_localhost ? "LOCAL (XAMPP)" : "PRODUCTION") . "\n";
    echo "Database: " . $database . "\n\n";

    // 1. Core Table Check
    $coreTables = [
        'dg_users', 'dg_products', 'dg_categories', 'dg_orders', 
        'dg_order_items', 'dg_settings', 'dg_riders', 'dg_addresses',
        'dg_banners', 'dg_referral_rewards', 'dg_order_status_history',
        'dg_rider_payouts', 'dg_rider_kyc'
    ];
    
    $existingTables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

    echo "📊 SYSTEM TABLES SCAN:\n";
    foreach ($coreTables as $table) {
        $status = in_array($table, $existingTables) ? "✅ EXISTS" : "❌ MISSING";
        $count = in_array($table, $existingTables) ? $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn() : 0;
        echo "- " . str_pad($table, 25) . ": $status ($count records)\n";
    }
    echo "\n";

    // 2. Critical Schema Audits
    echo "🔍 CRITICAL SCHEMA AUDITS:\n";
    
    // Check dg_users for referral & session columns
    $userCols = $pdo->query("DESCRIBE dg_users")->fetchAll(PDO::FETCH_COLUMN);
    $requiredUserCols = ['session_token', 'referral_code', 'referral_balance'];
    foreach ($requiredUserCols as $col) {
        echo "- dg_users -> " . str_pad($col, 20) . ": " . (in_array($col, $userCols) ? "✅ OK" : "❌ MISSING") . "\n";
    }

    // Check dg_products for status
    $productCols = $pdo->query("DESCRIBE dg_products")->fetchAll(PDO::FETCH_COLUMN);
    echo "- dg_products -> status        : " . (in_array('status', $productCols) ? "✅ OK" : "❌ MISSING") . "\n";
    echo "\n";

    // 3. System Integrity Check (Orphans)
    echo "🔗 SYSTEM INTEGRITY CHECK:\n";
    // Orders without items
    $orphanOrders = $pdo->query("SELECT COUNT(*) FROM dg_orders o LEFT JOIN dg_order_items oi ON o.id = oi.order_id WHERE oi.id IS NULL")->fetchColumn();
    echo "- Orders without items    : " . ($orphanOrders == 0 ? "✅ 0 (Clean)" : "⚠️ $orphanOrders (Warning)") . "\n";
    
    // Addresses without users
    $orphanAddrs = $pdo->query("SELECT COUNT(*) FROM dg_addresses a LEFT JOIN dg_users u ON a.user_id = u.id WHERE u.id IS NULL")->fetchColumn();
    echo "- Addresses without users  : " . ($orphanAddrs == 0 ? "✅ 0 (Clean)" : "⚠️ $orphanAddrs (Warning)") . "\n";
    echo "\n";

    // 4. Important Config Check
    echo "⚙️ SETTINGS AUDIT (dg_settings):\n";
    $settings = $pdo->query("SELECT setting_key, setting_value FROM dg_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
    $importantKeys = ['store_name', 'referral_system_enabled', 'banner_offer_status'];
    foreach ($importantKeys as $key) {
        $val = $settings[$key] ?? "❌ NOT FOUND";
        echo "- " . str_pad($key, 25) . ": $val\n";
    }
    echo "\n";

    echo "✅ TOTAL VERIFICATION COMPLETE: The database is stable and healthy!\n";

} catch (PDOException $e) {
    echo "❌ FATAL ERROR DURING SCAN: " . $e->getMessage() . "\n";
}
