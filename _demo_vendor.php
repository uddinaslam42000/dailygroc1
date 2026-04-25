<?php
require 'includes/config.php';

// Create a demo vendor or update the first one
$email = "vendor@dailygroc.com";
$password = "123456";
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "Attempting to create or update demo vendor...\n";

// Check if it exists
$stmt = $pdo->prepare("SELECT id FROM dg_vendors WHERE email = ?");
$stmt->execute([$email]);
$vendor = $stmt->fetch();

if ($vendor) {
    // Update password
    $pdo->prepare("UPDATE dg_vendors SET password_hash = ?, status = 'approved', verification_status = 'verified' WHERE email = ?")->execute([$hash, $email]);
    echo "Updated existing vendor: \nEmail: $email \nPassword: $password\n";
} else {
    // Insert new
    $stmt = $pdo->prepare("INSERT INTO dg_vendors (owner_name, name, email, phone, password_hash, shop_name, status, verification_status, commission_rate) VALUES (?, ?, ?, ?, ?, ?, 'approved', 'verified', 5.00)");
    $stmt->execute(['Demo Vendor', 'Demo Vendor', $email, '9999999999', $hash, 'Daily Groc Supermart']);
    echo "Created new vendor: \nEmail: $email \nPassword: $password\n";
}
