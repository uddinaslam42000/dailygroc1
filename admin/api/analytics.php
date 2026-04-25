<?php
require_once __DIR__ . '/../../includes/config.php';

header('Content-Type: application/json');

// Check admin authentication
if (!isset($_SESSION['admin_user']) || $_SESSION['admin_user']['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$endDate   = $_GET['end_date'] ?? date('Y-m-d');

// Calculate previous period for trend comparison
$diff = strtotime($endDate) - strtotime($startDate);
$prevEndDate = date('Y-m-d', strtotime($startDate . ' -1 day'));
$prevStartDate = date('Y-m-d', strtotime($prevEndDate . ' -' . $diff . ' seconds'));

function getAnalyticsData($pdo, $start, $end) {
    // 1. Core KPIs
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM dg_orders WHERE DATE(created_at) BETWEEN ? AND ?");
    $stmt->execute([$start, $end]);
    $orders = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT SUM(grand_total) FROM dg_orders WHERE status = 'delivered' AND DATE(created_at) BETWEEN ? AND ?");
    $stmt->execute([$start, $end]);
    $revenue = $stmt->fetchColumn() ?? 0;

    // Commission (Assume 10% from base price of items)
    $stmt = $pdo->prepare("SELECT SUM(price * quantity * 0.10) FROM dg_order_items oi JOIN dg_orders o ON oi.order_id = o.id WHERE o.status = 'delivered' AND DATE(o.created_at) BETWEEN ? AND ?");
    $stmt->execute([$start, $end]);
    $commission = $stmt->fetchColumn() ?? 0;

    // Merchant Count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM dg_vendors WHERE status = 'approved' AND DATE(created_at) <= ?");
    $stmt->execute([$end]);
    $vendors = $stmt->fetchColumn();

    // User Count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM dg_users WHERE DATE(created_at) <= ?");
    $stmt->execute([$end]);
    $users = $stmt->fetchColumn();

    return [
        'orders' => (int)$orders,
        'revenue' => (float)$revenue,
        'commission' => (float)$commission,
        'vendors' => (int)$vendors,
        'users' => (int)$users
    ];
}

$current = getAnalyticsData($pdo, $startDate, $endDate);
$prev = getAnalyticsData($pdo, $prevStartDate, $prevEndDate);

function calculateTrend($curr, $p) {
    if ($p == 0) return $curr > 0 ? 100 : 0;
    return round((($curr - $p) / $p) * 100, 1);
}

// 2. Vendor Performance
$vendorPerf = $pdo->prepare("
    SELECT v.shop_name, COUNT(DISTINCT oi.order_id) as orders, SUM(oi.price * oi.quantity) as revenue
    FROM dg_order_items oi
    JOIN dg_vendors v ON oi.vendor_id = v.id
    JOIN dg_orders o ON oi.order_id = o.id
    WHERE o.status = 'delivered' AND DATE(o.created_at) BETWEEN ? AND ?
    GROUP BY v.id
    ORDER BY revenue DESC
    LIMIT 10
");
$vendorPerf->execute([$startDate, $endDate]);
$vendorPerfItems = $vendorPerf->fetchAll(PDO::FETCH_ASSOC);

// 3. Category Distribution
$catPerf = $pdo->prepare("
    SELECT c.name, SUM(oi.price * oi.quantity) as revenue
    FROM dg_order_items oi
    JOIN dg_products p ON oi.product_id = p.id
    JOIN dg_categories c ON p.category_id = c.id
    JOIN dg_orders o ON oi.order_id = o.id
    WHERE o.status = 'delivered' AND DATE(o.created_at) BETWEEN ? AND ?
    GROUP BY c.id
    ORDER BY revenue DESC
");
$catPerf->execute([$startDate, $endDate]);
$catPerfItems = $catPerf->fetchAll(PDO::FETCH_ASSOC);

// 4. Sales/Profit Trend
$trend = $pdo->prepare("
    SELECT DATE(o.created_at) as date, 
           SUM(o.grand_total) as revenue,
           SUM(oi.price * oi.quantity * 0.10) as profit
    FROM dg_orders o
    LEFT JOIN dg_order_items oi ON o.id = oi.order_id
    WHERE DATE(o.created_at) BETWEEN ? AND ?
    GROUP BY DATE(o.created_at)
    ORDER BY date ASC
");
$trend->execute([$startDate, $endDate]);
$trendItems = $trend->fetchAll(PDO::FETCH_ASSOC);

// 5. Order Status
$statusDist = $pdo->prepare("SELECT status, COUNT(*) as count FROM dg_orders WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY status");
$statusDist->execute([$startDate, $endDate]);
$statusDistItems = $statusDist->fetchAll(PDO::FETCH_ASSOC);

// 6. Top Products
$topProd = $pdo->prepare("
    SELECT p.name, c.name as category, SUM(oi.quantity) as qty, SUM(oi.price * oi.quantity) as revenue
    FROM dg_order_items oi
    JOIN dg_products p ON oi.product_id = p.id
    JOIN dg_categories c ON p.category_id = c.id
    JOIN dg_orders o ON oi.order_id = o.id
    WHERE DATE(o.created_at) BETWEEN ? AND ?
    GROUP BY p.id
    ORDER BY qty DESC
    LIMIT 15
");
$topProd->execute([$startDate, $endDate]);
$topProdItems = $topProd->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'kpis' => [
        'orders' => $current['orders'],
        'revenue' => $current['revenue'],
        'profit' => $current['commission'],
        'vendors' => $current['vendors'],
        'users' => $current['users'],
        'trends' => [
            'orders' => calculateTrend($current['orders'], $prev['orders']),
            'revenue' => calculateTrend($current['revenue'], $prev['revenue']),
            'profit' => calculateTrend($current['commission'], $prev['commission']),
            'vendors' => calculateTrend($current['vendors'], $prev['vendors']),
            'users' => calculateTrend($current['users'], $prev['users'])
        ]
    ],
    'vendor_performance' => $vendorPerfItems,
    'category_performance' => $catPerfItems,
    'trend_data' => $trendItems,
    'status_distribution' => $statusDistItems,
    'top_products' => $topProdItems
]);

