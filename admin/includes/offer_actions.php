<?php
require_once __DIR__ . '/../../includes/config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['admin_user']) || ($_SESSION['admin_user']['role'] ?? '') !== 'admin') {
    echo json_encode(['success' => false, 'msg' => 'Unauthorized']);
    exit;
}

$action = $_POST['action'] ?? '';

if ($action === 'delete_offer') {
    $id = (int)$_POST['id'];
    if ($pdo->prepare("DELETE FROM dg_delivery_offers WHERE id = ?")->execute([$id])) {
        echo json_encode(['success' => true]);
    }
    else {
        echo json_encode(['success' => false, 'msg' => 'Delete failed']);
    }
    exit;
}

if ($action === 'save_offer') {
    $id = isset($_POST['id']) && !empty($_POST['id']) ? (int)$_POST['id'] : null;
    $title = $_POST['title'] ?? '';
    $label = $_POST['label'] ?? 'Special Offer';
    $min_amount = $_POST['min_amount'] ?? 0;
    $category_id = isset($_POST['category_id']) && !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $expiry_date = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null;
    $discount_amount = isset($_POST['discount_amount']) ? floatval($_POST['discount_amount']) : 0;
    $status = $_POST['status'] ?? 'active';

    $imagePath = $_POST['existing_image'] ?? '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $fileName = 'offer-' . time() . '.' . $ext;
        $uploadDir = __DIR__ . '/../../assets/img/banners/';
        if (!is_dir($uploadDir))
            mkdir($uploadDir, 0755, true);
        if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $fileName)) {
            $imagePath = '/assets/img/banners/' . $fileName;
        }
    }

    try {
        if ($id) {
            $stmt = $pdo->prepare("UPDATE dg_delivery_offers SET title = ?, label = ?, min_amount = ?, category_id = ?, expiry_date = ?, image = ?, status = ?, discount_amount = ? WHERE id = ?");
            $stmt->execute([$title, $label, $min_amount, $category_id, $expiry_date, $imagePath, $status, $discount_amount, $id]);
        }
        else {
            $stmt = $pdo->prepare("INSERT INTO dg_delivery_offers (title, label, min_amount, category_id, expiry_date, image, status, discount_amount) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $label, $min_amount, $category_id, $expiry_date, $imagePath, $status, $discount_amount]);
        }
        echo json_encode(['success' => true]);
    }
    catch (Exception $e) {
        echo json_encode(['success' => false, 'msg' => $e->getMessage()]);
    }
    exit;
}
