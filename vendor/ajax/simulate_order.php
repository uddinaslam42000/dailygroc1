<?php
require_once __DIR__ . '/../../includes/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['vendor'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$vendor_id = $_SESSION['vendor']['id'];

try {
    // 1. Get random products for this vendor
    $stmt = $pdo->prepare("SELECT * FROM dg_products WHERE vendor_id = ? AND status = 'active' ORDER BY RAND() LIMIT 2");
    $stmt->execute([$vendor_id]);
    $products = $stmt->fetchAll();

    if (empty($products)) {
        echo json_encode(['status' => 'error', 'message' => 'No active products found for this vendor. Please add products first.']);
        exit;
    }

    $pdo->beginTransaction();

    // 2. Create Order
    $order_number = 'ORD-' . strtoupper(bin2hex(random_bytes(4)));
    $total_amount = 0;
    foreach($products as $p) $total_amount += $p['price'];

    $stmt = $pdo->prepare("INSERT INTO dg_orders (order_number, user_id, grand_total, status, payment_status, created_at) VALUES (?, ?, ?, 'pending', 'collected', NOW())");
    $stmt->execute([$order_number, 1, $total_amount]); // user_id 1 for demo
    $order_id = $pdo->lastInsertId();

    // 3. Create Order Items
    foreach($products as $p) {
        $stmt = $pdo->prepare("INSERT INTO dg_order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        $stmt->execute([$order_id, $p['id'], 1, $p['price']]);
    }

    $pdo->commit();

    echo json_encode(['status' => 'success', 'order_id' => $order_number]);

} catch (Exception $e) {
    if($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
