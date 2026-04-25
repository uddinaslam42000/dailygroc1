<?php
require 'includes/config.php';

$products_dir = 'e:/final23/Daily Groc/assets/img/products/';
$brain_dir = 'C:/Users/HP/.gemini/antigravity/brain/a347da9c-9b23-4505-b58e-53ff6424e08b/';

// Fix 15 category if it was missing
// If 15 is apples, let's put them in Fruit (1)
$pdo->exec("UPDATE dg_products SET category_id = 1 WHERE category_id = 15");

// Move last image
$last_img = 'pharma_wellness_essentials_demo_1775267333517.png';
if (file_exists($brain_dir . $last_img)) {
    copy($brain_dir . $last_img, $products_dir . $last_img);
}

$final_fill = [
    // Dry Fruits, Masala & Oil (ID 20)
    [20, 'Premium Cashews (Kaju)', 'premium-cashews', 299, 450, '250g', 'spices_masala_category_1775267184643.png', 'Crispy and crunchy premium cashews.'],
    [20, 'Organic Mustard Oil', 'mustard-oil', 185, 220, '1l', 'spices_masala_category_1775267184643.png', 'Cold-pressed high-quality mustard oil.'],

    // Sauces & Spreads (ID 17)
    [17, 'Tomato Ketchup', 'tomato-ketchup', 135, 160, '1kg', 'maggi_noodles_instant_food_1775267146077.png', 'Classic tangy tomato ketchup for all snacks.'],
    [17, 'Smooth Peanut Butter', 'peanut-butter', 199, 290, '350g', 'maggi_noodles_instant_food_1775267146077.png', 'Rich and creamy high-protein peanut butter.'],

    // Paan Corner (ID 19)
    [19, 'Sweet Meetha Paan', 'meetha-paan', 25, 40, 'pc', 'sweet_tooth_category_1775267214914.png', 'Traditional meetha paan with gulkand and nuts.'],

    // Pharma & Wellness (ID 22)
    [22, 'Multivitamin Capsules', 'multivitamins', 450, 600, '30 caps', 'pharma_wellness_essentials_demo_1775267333517.png', 'Complete daily health supplement for all.'],
    [22, 'Whey Protein Powder', 'whey-protein', 2499, 3200, '1kg', 'pharma_wellness_essentials_demo_1775267333517.png', 'High-quality whey protein for muscle growth.']
];

try {
    $stmt = $pdo->prepare("INSERT INTO dg_products 
    (category_id, name, slug, price, mrp, unit, unit_value, image, description, status, in_stock) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', 1)");

    foreach ($final_fill as $p) {
        $img_path = '/assets/img/products/' . $p[6];
        $stmt->execute([
            $p[0], $p[1], $p[2], $p[3], $p[4], $p[5], null, $img_path, $p[7]
        ]);
    }
    echo "✅ Final demo update complete.\n";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
