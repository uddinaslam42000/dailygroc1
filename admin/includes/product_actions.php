<?php
require_once __DIR__ . '/../../includes/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_user']) || $_SESSION['admin_user']['role'] !== 'admin') {
    echo json_encode(['success' => false, 'msg' => 'Unauthorized']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'list_by_cat') {
    $catId = intval($_GET['cat_id'] ?? 0);
    $stmt = $pdo->prepare("SELECT * FROM dg_products WHERE category_id = ? ORDER BY id DESC");
    $stmt->execute([$catId]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'products' => $products]);
    exit;
}

if ($action === 'delete') {
    $id = intval($_POST['id'] ?? 0);
    try {
        $stmt = $pdo->prepare("DELETE FROM dg_products WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'msg' => 'Product deleted successfully!']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'msg' => 'Delete failed']);
    }
}
?>
