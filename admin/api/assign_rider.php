<?php
require_once __DIR__ . '/../../includes/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_user']) || $_SESSION['admin_user']['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$order_id = $_POST['order_id'] ?? 0;
$rider_id = $_POST['rider_id'] ?? 0;

if (!$order_id || !$rider_id) {
    echo json_encode(['success' => false, 'error' => 'Invalid assignment data']);
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. Update order status and set rider
    $stmt = $pdo->prepare("UPDATE dg_orders SET rider_id = ?, status = 'assigned' WHERE id = ?");
    $stmt->execute([$rider_id, $order_id]);

    // 2. Add to history
    $stmt = $pdo->prepare("INSERT INTO dg_order_status_history (order_id, status, notes) VALUES (?, 'assigned', ?)");
    $stmt->execute([$order_id, "Order assigned to rider ID: $rider_id"]);

    $pdo->commit();
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
