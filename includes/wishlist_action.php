<?php
require_once __DIR__ . '/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'msg' => 'Please login first', 'auth' => false]);
    exit;
}

$user_id = $_SESSION['user']['id'];
$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$action = isset($_POST['action']) ? $_POST['action'] : 'toggle';

if (!$product_id) {
    echo json_encode(['success' => false, 'msg' => 'Invalid product']);
    exit;
}

try {
    if ($action === 'toggle') {
        // Check if already in wishlist
        $stmt = $pdo->prepare("SELECT id FROM dg_wishlist WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$user_id, $product_id]);
        $exists = $stmt->fetch();

        if ($exists) {
            // Remove
            $stmt = $pdo->prepare("DELETE FROM dg_wishlist WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$user_id, $product_id]);
            echo json_encode(['success' => true, 'action' => 'removed', 'msg' => 'Removed from wishlist']);
        } else {
            // Add
            $stmt = $pdo->prepare("INSERT INTO dg_wishlist (user_id, product_id) VALUES (?, ?)");
            $stmt->execute([$user_id, $product_id]);
            echo json_encode(['success' => true, 'action' => 'added', 'msg' => 'Added to wishlist']);
        }
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'msg' => 'Database error']);
}
