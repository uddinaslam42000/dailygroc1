<?php
require_once __DIR__ . '/includes/config.php';

$orderSearch = $_GET['order'] ?? '';
$orderId = $_GET['order_id'] ?? 0;

if (!$orderSearch && !$orderId) {
    echo json_encode(['error' => 'Missing order identifier']);
    exit;
}

if ($orderId) {
    $stmt = $pdo->prepare("SELECT o.status, o.rider_id, r.current_lat, r.current_lng, r.name as rider_name, r.phone as rider_phone, r.profile_photo as rider_photo 
                          FROM dg_orders o 
                          LEFT JOIN dg_riders r ON o.rider_id = r.id 
                          WHERE o.id = ?");
    $stmt->execute([$orderId]);
} else {
    $stmt = $pdo->prepare("SELECT o.status, o.rider_id, r.current_lat, r.current_lng, r.name as rider_name, r.phone as rider_phone, r.profile_photo as rider_photo 
                          FROM dg_orders o 
                          LEFT JOIN dg_riders r ON o.rider_id = r.id 
                          WHERE o.order_number = ?");
    $stmt->execute([$orderSearch]);
}

$order = $stmt->fetch();

if ($order) {
    echo json_encode([
        'status' => $order['status'],
        'rider' => $order['rider_id'] ? [
            'name' => $order['rider_name'],
            'phone' => $order['rider_phone'],
            'photo' => $order['rider_photo'],
            'lat' => $order['current_lat'],
            'lng' => $order['current_lng']
        ] : null
    ]);
} else {
    echo json_encode(['error' => 'Order not found']);
}
