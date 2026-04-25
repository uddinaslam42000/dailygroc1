<?php
require_once __DIR__ . '/includes/config.php';
$blocks = $pdo->query("SELECT * FROM dg_for_you_blocks")->fetchAll(PDO::FETCH_ASSOC);
foreach($blocks as $b) {
    echo "BLOCK: " . $b['id'] . " | TITLE: " . $b['title'] . "\n";
}
$products = $pdo->query("SELECT p.id, p.name, p.image, fyp.block_id FROM dg_products p JOIN dg_for_you_products fyp ON p.id = fyp.product_id")->fetchAll(PDO::FETCH_ASSOC);
foreach($products as $p) {
    echo "PROD: " . $p['id'] . " | NAME: " . $p['name'] . " | IMAGE: " . $p['image'] . " | BLOCK: " . $p['block_id'] . "\n";
}
