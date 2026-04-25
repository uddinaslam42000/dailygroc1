<?php
require_once __DIR__ . '/../includes/config.php';

if (!isset($_SESSION['rider'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$rider_id = $_SESSION['rider']['id'];

$stmt = $pdo->prepare("(SELECT 'order' as type, o.id, o.order_number as ref, re.total_earned as amount, o.status, o.created_at as tx_date, '' as extra 
                        FROM dg_orders o 
                        JOIN dg_rider_earnings re ON o.id = re.order_id 
                        WHERE o.rider_id = ? AND o.status = 'delivered')
                       UNION 
                       (SELECT 'withdrawal' as type, w.id, w.status as ref, w.amount as amount, w.status, w.requested_at as tx_date, w.transaction_ref as extra 
                        FROM dg_rider_withdrawals w 
                        WHERE w.rider_id = ?)
                       ORDER BY tx_date DESC");
$stmt->execute([$rider_id, $rider_id]);
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['success' => true, 'data' => $history]);
