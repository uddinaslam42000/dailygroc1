<?php
require 'includes/config.php';

// 1. Get a test user and rider
$user = $pdo->query("SELECT id FROM dg_users WHERE role = 'customer' LIMIT 1")->fetchColumn();
$rider = $pdo->query("SELECT id FROM dg_riders LIMIT 1")->fetchColumn();

if (!$user || !$rider) {
    echo "Need at least one user and one rider in DB.\n";
    exit;
}

// 2. Create a dummy order
$orderNum = 'ORD' . time();
$pdo->prepare("INSERT INTO dg_orders (order_number, user_id, rider_id, status, subtotal, delivery_fee, taxes, grand_total, address_text, lat, lng, created_at) 
              VALUES (?, ?, ?, 'on_way', 500, 40, 25, 565, 'Test Customer Home, Guwahati', 26.1550, 91.7450, NOW())")
    ->execute([$orderNum, $user, $rider]);

$orderId = $pdo->lastInsertId();

// 3. Set rider location to store
$pdo->prepare("UPDATE dg_riders SET current_lat = 26.1445, current_lng = 91.7362, is_online = 1 WHERE id = ?")
    ->execute([$rider]);

echo "Created Order ID: $orderId (Order Number: $orderNum)\n";
echo "Now run simulate_tracking.php to move rider.\n";
