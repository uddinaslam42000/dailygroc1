<?php
require_once __DIR__ . '/../../includes/config.php';

if (!isset($_GET['id'])) {
    echo json_encode([]);
    exit;
}

$stmt = $pdo->prepare("SELECT product_id FROM dg_for_you_products WHERE block_id = ?");
$stmt->execute([$_GET['id']]);
echo json_encode($stmt->fetchAll(PDO::FETCH_COLUMN));
?>
