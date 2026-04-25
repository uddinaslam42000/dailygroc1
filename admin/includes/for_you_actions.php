<?php
require_once __DIR__ . '/../../includes/config.php';
header('Content-Type: application/json');

// Check if admin
if (!isset($_SESSION['admin_user'])) {
    echo json_encode(['success' => false, 'msg' => 'Unauthorized']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'save_block') {
    $id = $_POST['id'] ?? null;
    $title = $_POST['title'];
    $description = $_POST['description'] ?? '';
    $btn_label = $_POST['btn_label'] ?? '';
    $btn_link = $_POST['btn_link'] ?? '';
    $status = $_POST['status'] ?? 'active';
    $products = $_POST['products'] ?? []; // Array of IDs

    try {
        if ($id) {
            $stmt = $pdo->prepare("UPDATE dg_for_you_blocks SET title = ?, description = ?, btn_label = ?, btn_link = ?, status = ? WHERE id = ?");
            $stmt->execute([$title, $description, $btn_label, $btn_link, $status, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO dg_for_you_blocks (title, description, btn_label, btn_link, status) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$title, $description, $btn_label, $btn_link, $status]);
            $id = $pdo->lastInsertId();
        }

        // Sync products
        $pdo->prepare("DELETE FROM dg_for_you_products WHERE block_id = ?")->execute([$id]);
        foreach ($products as $p_id) {
            $pdo->prepare("INSERT INTO dg_for_you_products (block_id, product_id) VALUES (?, ?)")->execute([$id, $p_id]);
        }

        echo json_encode(['success' => true, 'id' => $id]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'msg' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'delete_block') {
    $id = $_POST['id'];
    $pdo->prepare("DELETE FROM dg_for_you_blocks WHERE id = ?")->execute([$id]);
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'toggle_global') {
    $value = $_POST['value'];
    $stmt = $pdo->prepare("UPDATE dg_settings SET setting_value = ? WHERE setting_key = 'show_for_you_section'");
    $stmt->execute([$value]);
    echo json_encode(['success' => true]);
    exit;
}
