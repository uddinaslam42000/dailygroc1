<?php
require_once __DIR__ . '/../../includes/config.php';

if (!isset($_SESSION['vendor'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$vendor_id = $_SESSION['vendor']['id'];

// Get count of pending orders for this vendor
$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT o.id) as pending_count 
    FROM dg_orders o 
    JOIN dg_order_items oi ON o.id = oi.order_id 
    JOIN dg_products p ON oi.product_id = p.id
    WHERE p.vendor_id = ? AND o.status = 'pending'
");
$stmt->execute([$vendor_id]);
$pending_count = $stmt->fetchColumn();

header('Content-Type: application/json');
echo json_encode([
    'status' => 'success',
    'pending_count' => (int)$pending_count
]);
