<?php
require_once __DIR__ . '/../../includes/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_user']) || $_SESSION['admin_user']['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

try {
    $metrics = [
        'total_orders' => $pdo->query("SELECT COUNT(*) FROM dg_orders")->fetchColumn(),
        'pending_orders' => $pdo->query("SELECT COUNT(*) FROM dg_orders WHERE status IN ('placed', 'pending', 'assigned', 'packed', 'picked_up', 'on_way', 'in_transit')")->fetchColumn(),
        'total_customers' => $pdo->query("SELECT COUNT(*) FROM dg_users WHERE role = 'user'")->fetchColumn(),
        'total_products' => $pdo->query("SELECT COUNT(*) FROM dg_products")->fetchColumn(),
        'low_stock' => $pdo->query("SELECT COUNT(*) FROM dg_products WHERE (stock_qty <= low_stock_threshold OR in_stock = 0)")->fetchColumn(),
        'revenue' => $pdo->query("SELECT SUM(grand_total) FROM dg_orders WHERE status = 'delivered'")->fetchColumn() ?? 0,
        'pending_withdrawals' => $pdo->query("SELECT COUNT(*) FROM dg_rider_withdrawals WHERE status = 'pending'")->fetchColumn(),
    ];

    $recentOrders = $pdo->query("SELECT o.*, u.name as customer_name 
                                FROM dg_orders o 
                                JOIN dg_users u ON o.user_id = u.id 
                                ORDER BY o.created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

    $pendingWithdrawals = $pdo->query("SELECT w.*, r.name as rider_name 
                                     FROM dg_rider_withdrawals w 
                                     JOIN dg_riders r ON w.rider_id = r.id 
                                     WHERE w.status = 'pending' 
                                     ORDER BY w.requested_at DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);

    // Format numbers for clean display
    $metrics['total_orders_fmt'] = number_format($metrics['total_orders']);
    $metrics['revenue_fmt'] = '₹' . number_format($metrics['revenue']);
    $metrics['total_products_fmt'] = number_format($metrics['total_products']);
    $metrics['total_customers_fmt'] = number_format($metrics['total_customers']);

    echo json_encode([
        'metrics' => $metrics,
        'recent_orders' => $recentOrders,
        'pending_withdrawals' => $pendingWithdrawals
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
