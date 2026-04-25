<?php
require_once __DIR__ . '/includes/config.php';

try {
    $email = 'vendor@dailygroc.com';
    $pass = 'vendor1234';
    $hash = password_hash($pass, PASSWORD_BCRYPT);
    
    // Check if exists
    $stmt = $pdo->prepare("SELECT id FROM dg_vendors WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo "Sample vendor already exists.\n";
    } else {
        $stmt = $pdo->prepare("INSERT INTO dg_vendors (name, email, phone, password_hash, shop_name, shop_address, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute(['Test Merchant', $email, '+910000000000', $hash, 'Daily Fresh Mart', 'Sample Market St, City', 'approved']);
        echo "✅ Sample vendor created successfully.\n";
    }
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
