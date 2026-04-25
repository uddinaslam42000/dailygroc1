<?php
require_once __DIR__ . '/../../includes/config.php';

if (!isset($_SESSION['admin_user']) || ($_SESSION['admin_user']['role'] ?? '') !== 'admin') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'msg' => 'Unauthorized']);
    exit;
}

$action = $_POST['action'] ?? '';

if ($action === 'toggle_visibility') {
    $id = (int)$_POST['id'];
    $val = (int)$_POST['is_visible'];
    $stmt = $pdo->prepare("UPDATE dg_homepage_sections SET is_visible = ? WHERE id = ?");
    $stmt->execute([$val, $id]);
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'update_order') {
    $orders = $_POST['orders'] ?? [];
    foreach ($orders as $o) {
        $stmt = $pdo->prepare("UPDATE dg_homepage_sections SET sort_order = ?, is_visible = ? WHERE section_key = ?");
        $stmt->execute([(int)$o['order'], (int)$o['is_visible'], $o['key']]);
    }
    echo json_encode(['success' => true]);
    exit;
}

echo json_encode(['success' => false, 'msg' => 'Invalid action']);
