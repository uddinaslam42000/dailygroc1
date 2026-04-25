<?php
require_once __DIR__ . '/includes/config.php';

$sql = [
    // 1. Earnings configuration
    "CREATE TABLE IF NOT EXISTS dg_earnings_config (
        id INT AUTO_INCREMENT PRIMARY KEY,
        config_key VARCHAR(50) UNIQUE NOT NULL,
        config_value DECIMAL(10,2) NOT NULL,
        description VARCHAR(255),
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )",

    // 2. Incentive definitions
    "CREATE TABLE IF NOT EXISTS dg_incentives (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        type ENUM('target_daily', 'target_weekly', 'peak_hour', 'weather', 'other') NOT NULL,
        condition_value INT NULL,
        reward_amount DECIMAL(10,2) NOT NULL,
        reward_type ENUM('fixed', 'multiplier') DEFAULT 'fixed',
        is_active BOOLEAN DEFAULT TRUE,
        valid_from DATE NULL,
        valid_to DATE NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",

    // 3. New Rider earnings table (dropping old simple one if exists or adding to it)
    "DROP TABLE IF EXISTS dg_rider_earnings",
    "CREATE TABLE dg_rider_earnings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        rider_id INT NOT NULL,
        order_id INT NOT NULL UNIQUE,
        base_pay DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        distance_km DECIMAL(5,2) NOT NULL DEFAULT 0.00,
        distance_pay DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        peak_hour_multiplier DECIMAL(3,2) DEFAULT 1.00,
        weather_bonus DECIMAL(10,2) DEFAULT 0.00,
        tip_amount DECIMAL(10,2) DEFAULT 0.00,
        incentive_amount DECIMAL(10,2) DEFAULT 0.00,
        total_earned DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        calculated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",

    // 4. Rider incentives earned
    "CREATE TABLE IF NOT EXISTS dg_rider_incentives (
        id INT AUTO_INCREMENT PRIMARY KEY,
        rider_id INT NOT NULL,
        incentive_id INT NOT NULL,
        order_id INT NULL,
        amount DECIMAL(10,2) NOT NULL,
        earned_date DATE NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",

    // 5. Rider payouts
    "CREATE TABLE IF NOT EXISTS dg_rider_payouts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        rider_id INT NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        payout_date TIMESTAMP NULL,
        status ENUM('pending', 'paid', 'cancelled') DEFAULT 'pending',
        transaction_reference VARCHAR(100) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        paid_at TIMESTAMP NULL
    )",
    
    // Add wallet_balance and total_earned columns to dg_riders if not exist
    "ALTER TABLE dg_riders ADD COLUMN IF NOT EXISTS wallet_balance DECIMAL(10,2) DEFAULT 0.00",
    "ALTER TABLE dg_riders ADD COLUMN IF NOT EXISTS total_earnings_lifetime DECIMAL(10,2) DEFAULT 0.00",
    "ALTER TABLE dg_orders ADD COLUMN IF NOT EXISTS distance_km DECIMAL(5,2) DEFAULT 0.00",
    "ALTER TABLE dg_orders ADD COLUMN IF NOT EXISTS tip_amount DECIMAL(10,2) DEFAULT 0.00"
];

foreach ($sql as $q) {
    try {
        $pdo->exec($q);
        echo "✅ Executed: " . substr($q, 0, 50) . "...\n";
    } catch (PDOException $e) {
        echo "❌ Error: " . $e->getMessage() . "\n";
    }
}

// Seed default configs
$configs = [
    ['base_pay', 25.00, 'Base amount per delivery'],
    ['per_km_rate', 7.00, 'Additional amount per km'],
    ['minimum_guarantee', 40.00, 'Minimum pay per delivery'],
    ['peak_hour_multiplier', 1.25, 'Multiplier for peak hours (1.25 = 125%)'],
    ['rain_bonus', 15.00, 'Extra pay during rain'],
    ['target_10_deliveries', 150.00, 'Bonus for completing 10 deliveries in a day'],
    ['is_raining', 0.00, 'Manual rain bonus toggle (1=On, 0=Off)']
];

$stmt = $pdo->prepare("INSERT IGNORE INTO dg_earnings_config (config_key, config_value, description) VALUES (?, ?, ?)");
foreach ($configs as $c) {
    $stmt->execute($c);
}
echo "✅ Default configs seeded.\n";
