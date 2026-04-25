<?php
require_once __DIR__ . '/../../includes/config.php';
header('Content-Type: application/json');

// Auth check
if (!isset($_SESSION['admin_user']) || ($_SESSION['admin_user']['role'] ?? '') !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$action = $_POST['action'] ?? '';

try {
    if ($action === 'save') {
        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $pin = trim($_POST['pincode'] ?? '');
        
        if (empty($pin)) {
            echo json_encode(['success' => false, 'error' => 'Pincode is required']);
            exit;
        }

        if ($id) {
            $stmt = $pdo->prepare("UPDATE dg_pincodes SET pincode = ? WHERE id = ?");
            $stmt->execute([$pin, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO dg_pincodes (pincode, status) VALUES (?, 'active') ON DUPLICATE KEY UPDATE status = 'active', pincode = ?");
            $stmt->execute([$pin, $pin]);
        }
        echo json_encode(['success' => true]);
    } 
    elseif ($action === 'toggle') {
        $id = (int)$_POST['id'];
        $status = $_POST['status'] === 'active' ? 'active' : 'inactive';
        $pdo->prepare("UPDATE dg_pincodes SET status = ? WHERE id = ?")->execute([$status, $id]);
        echo json_encode(['success' => true]);
    }
    elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $pdo->prepare("DELETE FROM dg_pincodes WHERE id = ?")->execute([$id]);
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
exit;
