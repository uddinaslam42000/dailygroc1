<?php
require 'includes/config.php';

// 1. Ensure User
$user = $pdo->query("SELECT id FROM dg_users WHERE email = 'test@example.com' LIMIT 1")->fetchColumn();
if (!$user) {
    echo "Creating dummy user...\n";
    $pdo->prepare("INSERT INTO dg_users (name, email, phone, role, password_hash) VALUES (?, ?, ?, ?, ?)")
        ->execute(['Test User', 'test@example.com', '1234567890', 'customer', password_hash('password', PASSWORD_DEFAULT)]);
    $user = $pdo->lastInsertId();
}


// 2. Ensure Rider
$rider = $pdo->query("SELECT id FROM dg_riders LIMIT 1")->fetchColumn();
if (!$rider) {
    echo "Creating dummy rider...\n";
    $pdo->prepare("INSERT INTO dg_riders (name, email, phone, is_online, current_lat, current_lng) VALUES (?, ?, ?, ?, ?, ?)")
        ->execute(['Test Rider', 'rider@example.com', '0987654321', 1, 26.1445, 91.7362]);
    $rider = $pdo->lastInsertId();
}

// 3. Create active order
$orderNum = 'TRACK' . time();
$pdo->prepare("INSERT INTO dg_orders (order_number, user_id, rider_id, status, subtotal, delivery_fee, taxes, grand_total, address_text, lat, lng, created_at) 
              VALUES (?, ?, ?, 'on_way', 100, 10, 5, 115, '123 Fake Street, Guwahati', 26.1550, 91.7450, NOW())")
    ->execute([$orderNum, $user, $rider]);
$orderId = $pdo->lastInsertId();

echo "Tracking Order ID: $orderId\n";

// 4. Start Simulation
$startLat = 26.1445; $startLng = 91.7362;
$endLat = 26.1550; $endLng = 91.7450;

for ($i = 0; $i <= 20; $i++) {
    $interLat = $startLat + ($endLat - $startLat) * ($i / 20);
    $interLng = $startLng + ($endLng - $startLng) * ($i / 20);
    echo "Rider at ($interLat, $interLng)\n";
    $pdo->prepare("UPDATE dg_riders SET current_lat = ?, current_lng = ? WHERE id = ?")->execute([$interLat, $interLng, $rider]);
    usleep(500000); // 0.5s
}

echo "Done. Open http://localhost:8000/order_details.php?id=$orderId in your browser.\n";
