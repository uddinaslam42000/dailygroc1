<?php
require_once __DIR__ . '/includes/config.php';

// Simulate a new order being placed by a customer
$user = $pdo->query("SELECT id FROM dg_users LIMIT 1")->fetch();
$user_id = $user['id'];

$order_number = 'DG' . rand(1000, 9999);
$address = "Flat 102, Sunshine Apts, Sector 4, HSR Layout";

$stmt = $pdo->prepare("INSERT INTO dg_orders 
    (user_id, order_number, subtotal, delivery_fee, grand_total, address_text, status, distance_km) 
    VALUES (?, ?, 350.00, 40.00, 390.00, ?, 'placed', 3.5)");
$stmt->execute([$user_id, $order_number, $address]);
$order_id = $pdo->lastInsertId();

$pdo->prepare("INSERT INTO dg_order_status_history (order_id, status) VALUES (?, 'placed')")->execute([$order_id]);

echo "✅ New Order #$order_number (ID: $order_id) placed. Check Rider App now!\n";
