<?php
require 'includes/config.php';

try {
    $stmt = $pdo->query("SELECT id, name, description FROM dg_products WHERE category_id = 1");
    $fruits = $stmt->fetchAll();

    $updateStmt = $pdo->prepare("UPDATE dg_products SET 
        meta_title = ?, 
        meta_description = ?, 
        meta_tags = ?, 
        sku = ?, 
        rating = 4.9, 
        short_description = ? 
        WHERE id = ?");

    foreach ($fruits as $fruit) {
        $metaTitle = "Buy Fresh " . $fruit['name'] . " Online | Daily Groc";
        $metaDesc = "Get high-quality, farm-fresh " . $fruit['name'] . " delivered to your doorstep. Best prices on Daily Groc grocery store.";
        $tags = strtolower($fruit['name']) . ", fresh fruit, organic, seasonal, daily groc, india";
        $sku = "FRT-" . str_pad($fruit['id'], 4, '0', STR_PAD_LEFT);
        $shortDesc = "Superior quality fresh " . strtolower($fruit['name']) . ". Handpicked and naturally ripened.";

        $updateStmt->execute([
            $metaTitle,
            $metaDesc,
            $tags,
            $sku,
            $shortDesc,
            $fruit['id']
        ]);
        echo "Updated SEO for: " . $fruit['name'] . "\n";
    }
    echo "SEO Data successfully populated for all fruits.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
