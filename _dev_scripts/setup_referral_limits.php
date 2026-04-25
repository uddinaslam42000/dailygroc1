<?php
/**
 * Daily Groc Referral Rewards Table Setup
 */
require_once __DIR__ . '/../includes/config.php';

try {
    // 1. Create dg_referral_rewards Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS dg_referral_rewards (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        order_id INT NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_user_month (user_id, created_at)
    )");
    echo "✅ Table 'dg_referral_rewards' created/verified.\n";

    // 2. Add setting
    $pdo->prepare("INSERT IGNORE INTO dg_settings (setting_key, setting_value) VALUES ('referral_monthly_limit', '1000.00')")->execute();
    echo "✅ Setting 'referral_monthly_limit' added.\n";

    // 3. Double check dg_users columns
    $cols = $pdo->query("DESCRIBE dg_users")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('session_token', $cols)) {
        $pdo->exec("ALTER TABLE dg_users ADD COLUMN session_token VARCHAR(255) NULL");
        echo "✅ Column 'session_token' added.\n";
    }

    if (!in_array('referral_code', $cols)) {
        $pdo->exec("ALTER TABLE dg_users ADD COLUMN referral_code VARCHAR(10) UNIQUE AFTER phone");
        $pdo->exec("ALTER TABLE dg_users ADD COLUMN referred_by INT NULL AFTER referral_code");
        $pdo->exec("ALTER TABLE dg_users ADD COLUMN referral_balance DECIMAL(10,2) DEFAULT 0 AFTER referred_by");
        echo "✅ dg_users referral columns added.\n";
    } else {
         echo "✅ dg_users referral columns already exist.\n";
    }

} catch (PDOException $e) {
    die("❌ Error during setup: " . $e->getMessage() . "\n");
}
