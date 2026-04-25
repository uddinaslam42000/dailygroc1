<?php
require_once __DIR__ . '/../includes/config.php';

if (!isset($_SESSION['admin_user']) || ($_SESSION['admin_user']['role'] ?? '') !== 'admin') {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$rider_id = $_GET['id'] ?? 0;

if ($rider_id) {
    $stmt = $pdo->prepare("SELECT * FROM dg_riders WHERE id = ?");
    $stmt->execute([$rider_id]);
    $rider = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($rider) {
        unset($rider['password']); // Safety
        echo json_encode($rider);
    } else {
        echo json_encode(['error' => 'Rider not found']);
    }
} else {
    echo json_encode(['error' => 'Invalid ID']);
}
