<?php
require 'includes/config.php';

try {
    // Fetch all products that have empty SEO fields
    $stmt = $pdo->query("SELECT id, name, description, short_description FROM dg_products");
    $all_products = $stmt->fetchAll();

    $updateStmt = $pdo->prepare("UPDATE dg_products SET 
        meta_title = ?, 
        meta_description = ?, 
        sku = ?, 
        short_description = ?,
        description = ?
        WHERE id = ?");

    $count = 0;
    foreach ($all_products as $p) {
        $metaTitle = "Buy " . $p['name'] . " Online at Best Price | Daily Groc";
        $metaDesc = "Shop fresh " . $p['name'] . " from Daily Groc. High quality, quick delivery, and best market prices. Order now for farm-fresh groceries.";
        
        $sku = "DG-" . strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $p['name']), 0, 3)) . "-" . str_pad($p['id'], 4, '0', STR_PAD_LEFT);
        
        $shortDesc = $p['short_description'] ?: "Fresh and premium quality " . strtolower($p['name']) . " delivered straight to your home.";
        $description = $p['description'] ?: "Elevate your kitchen with our premium " . $p['name'] . ". Carefully selected for freshness and taste, this is a staple for every healthy household. Store in a cool, dry place for maximum shelf life. Enjoy the natural goodness of farm-fresh produce with Daily Groc.";

        $updateStmt->execute([
            $metaTitle,
            $metaDesc,
            $sku,
            $shortDesc,
            $description,
            $p['id']
        ]);
        $count++;
    }
    echo "Successfully updated SEO & descriptions for $count products.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
