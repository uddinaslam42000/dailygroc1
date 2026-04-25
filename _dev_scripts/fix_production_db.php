<?php
/**
 * Daily Groc Production Database - Fix SQL for Referrals & Sessions
 * Upload this to your live server and run it to fix the "Unknown column" errors.
 */

// We manually use credentials to avoid environment detection issues
$servername = "localhost"; 
$username   = "celerita_barpeta"; 
$password   = "Aslam42@"; 
$database   = "celerita_barpeta"; 

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$database;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<h1>Daily Groc - Live Database Fix</h1>";
    echo "✅ Connected to production database: <b>$database</b><br><br>";

    // 1. Create Referral Rewards Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS dg_referral_rewards (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        order_id INT NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_user_month (user_id, created_at)
    )");
    echo "✅ Table 'dg_referral_rewards' verified.<br>";

    // 2. Add System Settings
    $pdo->prepare("INSERT IGNORE INTO dg_settings (setting_key, setting_value) VALUES ('referral_monthly_limit', '1000.00'), ('referral_system_enabled', '1'), ('referral_reward_amount', '50.00'), ('referral_min_order_value', '300.00')")->execute();
    echo "✅ Referral settings added.<br>";

    // 3. Fix dg_users Schema
    $cols = $pdo->query("DESCRIBE dg_users")->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('session_token', $cols)) {
        $pdo->exec("ALTER TABLE dg_users ADD COLUMN session_token VARCHAR(255) NULL");
        echo "✅ Column 'session_token' added.<br>";
    }

    if (!in_array('referral_code', $cols)) {
        $pdo->exec("ALTER TABLE dg_users ADD COLUMN referral_code VARCHAR(10) UNIQUE AFTER phone");
        $pdo->exec("ALTER TABLE dg_users ADD COLUMN referred_by INT NULL AFTER referral_code");
        $pdo->exec("ALTER TABLE dg_users ADD COLUMN referral_balance DECIMAL(10,2) DEFAULT 0 AFTER referred_by");
        echo "✅ Referral columns added.<br>";
    } else {
         echo "✅ Referral columns already exist.<br>";
    }

    echo "<br><h2 style='color:green;'>SUCCESS! Your live site should now be working correctly.</h2>";
    echo "<p>Please <b>DELETE this file</b> from your server after running it for security.</p>";

} catch (PDOException $e) {
    echo "<h2 style='color:red;'>❌ ERROR: " . $e->getMessage() . "</h2>";
    echo "<p>Possible causes: Incorrect database credentials or lack of permissions.</p>";
}
