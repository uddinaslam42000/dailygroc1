<?php
require_once __DIR__ . '/../../includes/config.php';
header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    echo json_encode([]);
    exit;
}

$product_id = (int)$_GET['id'];
$stmt = $pdo->prepare("SELECT id, image_path FROM dg_product_images WHERE product_id = ?");
$stmt->execute([$product_id]);
$images = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($images);
