<?php
require 'e:\final23\Daily Groc\includes\config.php';

try {
    // 1. Clear existing (just in case)
    $pdo->exec("DELETE FROM dg_for_you_products");
    $pdo->exec("DELETE FROM dg_for_you_blocks");

    // 2. Add sample blocks
    $blocks = [
        [
            'title' => 'Fresh Mornings',
            'description' => 'Everything you need for a healthy start.',
            'btn_label' => 'Shop Breakfast',
            'btn_link' => 'fruits-vegetables',
            'sort_order' => 1,
            'status' => 'active'
        ],
        [
            'title' => 'Kitchen Staples',
            'description' => 'Daily essentials for every pantry.',
            'btn_label' => 'View All',
            'btn_link' => 'staples-masalas',
            'sort_order' => 2,
            'status' => 'active'
        ]
    ];

    foreach ($blocks as $b) {
        $stmt = $pdo->prepare("INSERT INTO dg_for_you_blocks (title, description, btn_label, btn_link, sort_order, status) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$b['title'], $b['description'], $b['btn_label'], $b['btn_link'], $b['sort_order'], $b['status']]);
        $blockId = $pdo->lastInsertId();

        // Add some random products to each block
        $products = $pdo->query("SELECT id FROM dg_products ORDER BY RAND() LIMIT 4")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($products as $pid) {
            $pdo->prepare("INSERT INTO dg_for_you_products (block_id, product_id) VALUES (?, ?)")->execute([$blockId, $pid]);
        }
    }

    echo "✅ Home Sections seeded successfully.\n";

} catch (PDOException $e) {
    echo "❌ Seeding failed: " . $e->getMessage() . "\n";
}
