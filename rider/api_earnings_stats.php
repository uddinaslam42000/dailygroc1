<?php
require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['rider'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Login required']);
    exit;
}

$rider_id = $_SESSION['rider']['id'];
$period = $_GET['period'] ?? 'today';

try {
    if ($period === 'weekly') {
        // Last 7 days daily totals
        $stmt = $pdo->prepare("SELECT DATE(calculated_at) as label, SUM(total_earned) as value 
                               FROM dg_rider_earnings 
                               WHERE rider_id = ? AND calculated_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                               GROUP BY DATE(calculated_at) ORDER BY label ASC");
        $stmt->execute([$rider_id]);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $summary = $pdo->prepare("SELECT SUM(total_earned) as total, COUNT(*) as count 
                                  FROM dg_rider_earnings 
                                  WHERE rider_id = ? AND calculated_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
        $summary->execute([$rider_id]);
        $stats = $summary->fetch(PDO::FETCH_ASSOC);
        
    } elseif ($period === 'monthly') {
        // Daily totals for current month
        $stmt = $pdo->prepare("SELECT DATE(calculated_at) as label, SUM(total_earned) as value 
                               FROM dg_rider_earnings 
                               WHERE rider_id = ? AND MONTH(calculated_at) = MONTH(CURRENT_DATE())
                               GROUP BY DATE(calculated_at) ORDER BY label ASC");
        $stmt->execute([$rider_id]);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $summary = $pdo->prepare("SELECT SUM(total_earned) as total, COUNT(*) as count 
                                  FROM dg_rider_earnings 
                                  WHERE rider_id = ? AND MONTH(calculated_at) = MONTH(CURRENT_DATE())");
        $summary->execute([$rider_id]);
        $stats = $summary->fetch(PDO::FETCH_ASSOC);
    } else {
        // Today's details (already handled by main page, but provided for consistency)
        $stmt = $pdo->prepare("SELECT DATE_FORMAT(calculated_at, '%H:00') as label, SUM(total_earned) as value 
                               FROM dg_rider_earnings 
                               WHERE rider_id = ? AND DATE(calculated_at) = CURRENT_DATE()
                               GROUP BY label ORDER BY label ASC");
        $stmt->execute([$rider_id]);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $stats = [];
    }

    echo json_encode(['success' => true, 'data' => $data, 'stats' => $stats]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
