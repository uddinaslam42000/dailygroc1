<?php
require_once __DIR__ . '/../includes/config.php';

try {
    $settings = [
        'smtp_host' => 'smtp.gmail.com',
        'smtp_port' => '587',
        'smtp_username' => 'uddinaslam42000@gmail.com',
        'smtp_password' => 'xjcu ykju umgo bdhb',
        'smtp_from_name' => 'Daily Groc',
        'smtp_encryption' => 'tls'
    ];

    foreach ($settings as $key => $val) {
        $stmt = $pdo->prepare("INSERT INTO dg_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        $stmt->execute([$key, $val, $val]);
    }

    echo "✅ Success: Gmail SMTP configured in database.\n";
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
