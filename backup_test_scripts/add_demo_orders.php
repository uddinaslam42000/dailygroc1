<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/earnings_helper.php';

// 1. Get a Rider (Demo Rider)
$rider = $pdo->query("SELECT id FROM dg_riders WHERE email = 'rider@example.com' LIMIT 1")->fetch();
if (!$rider) die("Rider not found");
$rider_id = $rider['id'];

// 2. Get a User (Customer)
$user = $pdo->query("SELECT id FROM dg_users LIMIT 1")->fetch();
if (!$user) die("User not found");
$user_id = $user['id'];

$orders = [
    ['DG' . rand(1000, 9999), 150.00, 10.00, 5.00, 165.00, '456 Oak Ave, HSR', 4.5, 15.00],
    ['DG' . rand(1000, 9999), 220.00, 15.00, 8.00, 243.00, '123 Main St, Koramangala', 6.2, 0.00]
];

$earningsHelper = new EarningsHelper($pdo);

foreach ($orders as $o) {
    // Create Order
    $stmt = $pdo->prepare("INSERT INTO dg_orders 
        (user_id, rider_id, order_number, subtotal, delivery_fee, taxes, grand_total, address_text, status, distance_km, tip_amount) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'delivered', ?, ?)");
    $stmt->execute([
        $user_id, $rider_id, $o[0], $o[1], $o[2], $o[3], $o[4], $o[5], $o[6], $o[7]
    ]);
    
    $order_id = $pdo->lastInsertId();
    echo "✅ Created Order #$o[0] (ID: $order_id)\n";

    // Add to History
    $stmt = $pdo->prepare("INSERT INTO dg_order_status_history (order_id, status) VALUES (?, 'delivered')");
    $stmt->execute([$order_id]);

    // Calculate Earnings
    $earned = $earningsHelper->calculateForOrder($order_id);
    echo "💰 Earned: ₹$earned for this order.\n";
}

echo "\n--- SUCCESS: 2 Demo Orders Added ---\n";
