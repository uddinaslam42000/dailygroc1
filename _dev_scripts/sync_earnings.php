<?php
require_once __DIR__ . '/includes/config.php';

echo "--- Syncing Rider Earnings to Orders Table ---\n";

// 1. Update dg_orders.rider_earnings from dg_rider_earnings.total_earned
$stmt = $pdo->query("SELECT order_id, total_earned FROM dg_rider_earnings");
$syncCount = 0;
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $upd = $pdo->prepare("UPDATE dg_orders SET rider_earnings = ? WHERE id = ?");
    $upd->execute([$row['total_earned'], $row['order_id']]);
    $syncCount++;
}

echo "Synced $syncCount orders.\n";

// 2. Refresh total_earnings_lifetime in dg_riders
$stmt = $pdo->query("SELECT id FROM dg_riders");
while($rider = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $rider_id = $rider['id'];
    $sumStmt = $pdo->prepare("SELECT SUM(rider_earnings) as total FROM dg_orders WHERE rider_id = ? AND status = 'delivered'");
    $sumStmt->execute([$rider_id]);
    $total = $sumStmt->fetchColumn() ?: 0;
    
    $upd = $pdo->prepare("UPDATE dg_riders SET total_earnings_lifetime = ?, wallet_balance = ? WHERE id = ?");
    // We update wallet balance too just in case it got out of sync, though usually it should be managed via transactions.
    // For now, let's just make sure total_earnings_lifetime is correct.
    $upd->execute([$total, $total, $rider_id]); 
}

echo "Updated rider lifetime totals.\n";
