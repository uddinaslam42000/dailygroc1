<?php
require 'includes/config.php';

// 1. Get an existing order with a rider
$stmt = $pdo->query("SELECT o.id, o.rider_id, o.lat as customer_lat, o.lng as customer_lng, r.current_lat, r.current_lng 
                    FROM dg_orders o 
                    JOIN dg_riders r ON o.rider_id = r.id 
                    WHERE o.status NOT IN ('delivered', 'cancelled')
                    LIMIT 1");
$order = $stmt->fetch();

if (!$order) {
    echo "No active order found.\n";
    exit;
}

echo "Simulating order #{$order['id']} for rider #{$order['rider_id']}\n";

// 2. Set status to 'on_way'
$pdo->prepare("UPDATE dg_orders SET status = 'on_way' WHERE id = ?")->execute([$order['id']]);

// 3. Move rider slightly closer to customer (10 steps)
$startLat = $order['current_lat'] ?: 26.1445;
$startLng = $order['current_lng'] ?: 91.7362;
$endLat = $order['customer_lat'] ?: 26.1550;
$endLng = $order['customer_lng'] ?: 91.7450;

for ($i = 0; $i <= 10; $i++) {
    $interLat = $startLat + ($endLat - $startLat) * ($i / 10);
    $interLng = $startLng + ($endLng - $startLng) * ($i / 10);
    
    echo "Step $i: Rider at ($interLat, $interLng)\n";
    $pdo->prepare("UPDATE dg_riders SET current_lat = ?, current_lng = ? WHERE id = ?")
        ->execute([$interLat, $interLng, $order['rider_id']]);
    
    sleep(1); 
}

echo "Simulation complete.\n";
