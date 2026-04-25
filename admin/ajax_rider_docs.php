<?php
require_once __DIR__ . '/../includes/config.php';

// Simple check if user is admin (you should add proper admin check logic here)
// For now, assuming anyone hitting this from admin folder is fine if session has admin role
if (!isset($_SESSION['admin_user']) || $_SESSION['admin_user']['role'] !== 'admin') {
    http_response_code(403);
    exit;
}

$rider_id = $_REQUEST['rider_id'] ?? 0;
$action = $_REQUEST['action'] ?? 'get';

if ($action === 'update_status') {
    $doc_id = $_POST['doc_id'] ?? 0;
    $status = $_POST['status'] ?? '';
    $reason = $_POST['reason'] ?? '';
    
    $stmt = $pdo->prepare("UPDATE dg_rider_documents SET status = ?, rejection_reason = ? WHERE id = ?");
    $stmt->execute([$status, $reason, $doc_id]);
    echo json_encode(['success' => true]);
} else {
    $stmt = $pdo->prepare("SELECT * FROM dg_rider_documents WHERE rider_id = ?");
    $stmt->execute([$rider_id]);
    $docs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($docs);
}
