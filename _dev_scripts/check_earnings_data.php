<?php
require_once __DIR__ . '/includes/config.php';
$stmt = $pdo->query("SELECT id, rider_id, rider_earnings, status FROM dg_orders WHERE id IN (8, 9)");
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    print_r($row);
}

echo "\n--- Earnings Table ---\n";
$stmt = $pdo->query("SELECT * FROM dg_rider_earnings WHERE order_id IN (8, 9)");
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    print_r($row);
}
