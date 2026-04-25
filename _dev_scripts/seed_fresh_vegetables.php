<?php
require_once __DIR__ . '/includes/config.php';

echo "Starting seeding for Fresh Vegetables...\n";

// Ensure we have a "Fresh Vegetables" category
$catSlug = 'fresh-vegetables';
$checkCat = $pdo->prepare("SELECT id FROM dg_categories WHERE slug = ?");
$checkCat->execute([$catSlug]);
$catId = $checkCat->fetchColumn();

if (!$catId) {
    $stmt = $pdo->prepare("INSERT INTO dg_categories (name, slug, icon, status, sort_order) VALUES (?, ?, ?, 'active', 5)");
    $stmt->execute(['Fresh Vegetables', $catSlug, '🥦']);
    $catId = $pdo->lastInsertId();
    echo "Created 'Fresh Vegetables' category.\n";
} else {
    $pdo->prepare("UPDATE dg_categories SET status = 'active' WHERE id = ?")->execute([$catId]);
}

$vegetables = [
    // [Name, price, mrp, unit, image_url]
    ['Red Bell Pepper', 49, 59, '125 g', 'https://images.unsplash.com/photo-1563565312-82ca213b8f5a?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Spinach - Pack of 2 (Palak)', 31, 37, '2 x 200 g', 'https://images.unsplash.com/photo-1576045057995-568f588f82fb?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Green Cucumber (Kheera)', 31, 35, '500 g', 'https://images.unsplash.com/photo-1449333256619-d20778d0cd3a?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Organically Grown Ginger (Adrak)', 27, 31, '100 g', 'https://images.unsplash.com/photo-1615485290382-441e4d049cb5?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Beetroot (Chukandar)', 23, 29, '500 g', 'https://images.unsplash.com/photo-1615485500704-8e990f9900f7?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Spring Onion (Hari Pyaz)', 11, 13, '150 g', 'https://images.unsplash.com/photo-1618512496248-a07fe83aa8cb?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Yellow Bell Pepper', 49, 59, '125 g', 'https://images.unsplash.com/photo-1563565312-82ca213b8f5a?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Organically Grown Potato', 23, 29, '500 g', 'https://images.unsplash.com/photo-1518977676601-b53f02ac695d?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Curry Leaves (Kadi Patta)', 10, 12, '50 g', 'https://images.unsplash.com/photo-1556801712-76c8eb07bbc9?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Mint Leaves (Pudina)', 15, 18, '100 g', 'https://images.unsplash.com/photo-1556801712-76c8eb07bbc9?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Lady Finger - Pack of 2', 45, 55, '2 x 250 g', 'https://images.unsplash.com/photo-1623861214343-2ee960965e64?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Brinjal - Bharta', 30, 38, '500 g', 'https://images.unsplash.com/photo-1598170845058-32b9d6a5da37?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Fenugreek (Methi)', 16, 18, '250 g', 'https://images.unsplash.com/photo-1556801712-76c8eb07bbc9?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Organically Grown Lady Finger', 45, 55, '250 g', 'https://images.unsplash.com/photo-1623861214343-2ee960965e64?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Cabbage (Patta Gobhi)', 16, 20, '400 g', 'https://images.unsplash.com/photo-1591195853828-11db59a44f6b?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Green Peas - Pack of 2', 47, 59, '2 x 250 g', 'https://images.unsplash.com/photo-1556801712-76c8eb07bbc9?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Organically Grown Tomato', 34, 40, '500 g', 'https://images.unsplash.com/photo-1592924357228-91a4daadcfea?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Coriander (Without Roots)', 43, 51, '2 x 100 g', 'https://images.unsplash.com/photo-1556801712-76c8eb07bbc9?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Cherry Tomatoes', 43, 49, '200 g', 'https://images.unsplash.com/photo-1592924357228-91a4daadcfea?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Drumstick (Sahjan)', 30, 35, '250 g', 'https://images.unsplash.com/photo-1566385101042-1a0aa0c1268c?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Iceberg Lettuce', 34, 42, '250 g', 'https://images.unsplash.com/photo-1556801712-76c8eb07bbc9?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Arvi', 38, 43, '250 g', 'https://images.unsplash.com/photo-1518977676601-b53f02ac695d?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Baby Potato (Aloo)', 18, 22, '500 g', 'https://images.unsplash.com/photo-1518977676601-b53f02ac695d?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Peeled Garlic', 80, 95, '100 g', 'https://images.unsplash.com/photo-1540148426945-6cf22a6b2383?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Organically Grown Beetroot', 24, 29, '250 g', 'https://images.unsplash.com/photo-1615485500704-8e990f9900f7?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Lettuce Mix', 44, 53, '100 g', 'https://images.unsplash.com/photo-1556801712-76c8eb07bbc9?q=80&w=400&h=400&auto=format&fit=crop'],
    ['English Cucumber', 40, 51, '500 g', 'https://images.unsplash.com/photo-1449333256619-d20778d0cd3a?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Mixed Sprouts', 35, 42, '200 g', 'https://images.unsplash.com/photo-1556801712-76c8eb07bbc9?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Organically Grown Cucumber', 48, 57, '500 g', 'https://images.unsplash.com/photo-1449333256619-d20778d0cd3a?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Parsley', 34, 43, '25 g', 'https://images.unsplash.com/photo-1556801712-76c8eb07bbc9?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Baby Corn - Packet', 35, 45, '1 pc', 'https://images.unsplash.com/photo-1598170845058-32b9d6a5da37?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Yellow Zucchini', 40, 50, '1 pc', 'https://images.unsplash.com/photo-1449333256619-d20778d0cd3a?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Potato Carisma', 45, 55, '500 g', 'https://images.unsplash.com/photo-1518977676601-b53f02ac695d?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Chenopodium (Bathua)', 20, 25, '250 g', 'https://images.unsplash.com/photo-1556801712-76c8eb07bbc9?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Snacking Seedless Cucumber', 35, 45, '250 g', 'https://images.unsplash.com/photo-1449333256619-d20778d0cd3a?q=80&w=400&h=400&auto=format&fit=crop'],
    ['Turnip (Shalgam)', 25, 35, '500 g', 'https://images.unsplash.com/photo-1591130901921-3f0652bb3915?q=80&w=400&h=400&auto=format&fit=crop'],
];

$pdo->prepare("DELETE FROM dg_products WHERE category_id = ?")->execute([$catId]);
echo "Cleared existing products in Fresh Vegetables.\n";

// Fallback to avoid schema crash if MRP doesn't exist
$hasMrp = false;
$columns = $pdo->query("SHOW COLUMNS FROM dg_products")->fetchAll(PDO::FETCH_COLUMN);
if (in_array('mrp', $columns)) {
    $hasMrp = true;
    $insertProduct = $pdo->prepare("INSERT INTO dg_products (category_id, name, slug, price, mrp, unit, rating, reviews_count, image, description, in_stock) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
} else {
    $insertProduct = $pdo->prepare("INSERT INTO dg_products (category_id, name, slug, price, unit, rating, reviews_count, image, description, in_stock) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
}

$count = 0;
foreach ($vegetables as $v) {
    list($name, $price, $mrp, $unit, $imageUrl) = $v;
    $slug = strtolower(preg_replace('/[^a-z0-9]+/', '-', $name)) . '-' . rand(100, 999);
    
    // Check if the Unsplash image is broken
    $headers = @get_headers($imageUrl);
    if(!$headers || strpos($headers[0], '404') !== false) {
        $lines = explode(' ', $name, 3);
        $shortText = count($lines) > 2 ? urlencode($lines[0] . " " . $lines[1]) : urlencode($name);
        $imageUrl = "https://placehold.co/400x400/eaf6f3/065f46?text={$shortText}";
    }
    
    $rating = number_format(4 + (rand(0, 10) / 10), 1);
    $reviews = rand(50, 500);
    $desc = "Fresh, hand-picked $name. Quality guaranteed.";
    
    if ($hasMrp) {
        $insertProduct->execute([$catId, $name, $slug, $price, $mrp, $unit, $rating, $reviews, $imageUrl, $desc]);
    } else {
        $insertProduct->execute([$catId, $name, $slug, $price, $unit, $rating, $reviews, $imageUrl, $desc]);
    }
    $count++;
}
echo "Added $count vegetables to the database!\n";
