<?php
require_once __DIR__ . '/../../includes/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_user']) || $_SESSION['admin_user']['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

try {
    // A rider is considered "available" if they are online, approved, and haven't polled more than 5 mins ago
    // For this demo, we'll just check is_online and status
    $stmt = $pdo->query("SELECT * FROM dg_riders WHERE status = 'approved' AND is_online = 1 ORDER BY name ASC");
    $riders = $stmt->fetchAll();
    
    echo json_encode($riders);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
