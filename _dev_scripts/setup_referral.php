<?php
require __DIR__ . '/../includes/config.php';

try {
    // Add columns if they don't exist
    $cols = $pdo->query("DESCRIBE dg_users")->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('referral_code', $cols)) {
        $pdo->exec("ALTER TABLE dg_users ADD COLUMN referral_code VARCHAR(10) UNIQUE DEFAULT NULL AFTER id");
    }
    if (!in_array('referred_by', $cols)) {
        $pdo->exec("ALTER TABLE dg_users ADD COLUMN referred_by INT DEFAULT NULL AFTER referral_code");
    }
    if (!in_array('referral_balance', $cols)) {
        $pdo->exec("ALTER TABLE dg_users ADD COLUMN referral_balance DECIMAL(10,2) DEFAULT 0.00 AFTER referred_by");
    }

    // Add settings if missing
    $pdo->exec("INSERT IGNORE INTO dg_settings (setting_key, setting_value) VALUES 
        ('referral_system_enabled', '1'),
        ('referral_reward_amount', '50.00'),
        ('referral_min_order_value', '300.00')
    ");

    // Generate codes for existing users
    $users = $pdo->query("SELECT id FROM dg_users WHERE referral_code IS NULL OR referral_code = ''")->fetchAll();
    $stmt = $pdo->prepare("UPDATE dg_users SET referral_code = ? WHERE id = ?");
    foreach ($users as $u) {
        $code = 'DG' . strtoupper(substr(uniqid(), -6));
        $stmt->execute([$code, $u['id']]);
    }

    echo "✅ Database updated successfully.\n";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
