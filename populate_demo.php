<?php
require 'includes/config.php';

$brain_dir = 'C:/Users/HP/.gemini/antigravity/brain/a347da9c-9b23-4505-b58e-53ff6424e08b/';
$products_dir = 'e:/final23/Daily Groc/assets/img/products/';

// Move generated images
$image_map = [
    'spices'    => 'spices_masala_category_1775267184643.png',
    'munchies'  => 'potato_chips_munchies_1775267112759.png',
    'drinks'    => 'cola_bottle_cold_drinks_1775267127949.png',
    'instant'   => 'maggi_noodles_instant_food_1775267146077.png',
    'tea'       => 'tea_coffee_category_1775267200906.png',
    'bakery'    => 'fresh_bread_bakery_1775267164869.png',
    'sweets'    => 'sweet_tooth_category_1775267214914.png',
    'meat'      => 'chicken_meat_category_1775267232456.png',
    'baby'      => 'baby_care_set_demo_1775267256819.png',
    'cleaning'  => 'cleaning_essentials_demo_set_1775267271170.png'
];

foreach ($image_map as $key => $filename) {
    if (file_exists($brain_dir . $filename)) {
        copy($brain_dir . $filename, $products_dir . $filename);
    }
}

// Demo products data
$new_products = [
    // Spices & Masala (8)
    [8, 'Turmeric Powder', 'turmeric-powder', 45, 60, '100g', 'spices_masala_category_1775267184643.png', 'Pure and vibrant turmeric powder for all your curries.'],
    [8, 'Red Chili Powder', 'red-chili-powder', 55, 75, '100g', 'spices_masala_category_1775267184643.png', 'Extra hot and aromatic Kashmiri red chili powder.'],

    // Munchies (9)
    [9, 'Classic Salted Chips', 'classic-salted-chips', 20, 30, 'pack', 'potato_chips_munchies_1775267112759.png', 'Crunchy potato chips, perfectly salted for any time of day.'],
    [9, 'Spicy Masala Munchies', 'spicy-masala-munchies', 15, 25, 'pack', 'potato_chips_munchies_1775267112759.png', 'Irresistible spicy snack for your movie nights.'],

    // Cold Drinks & Juices (10)
    [10, 'Cold Cola Bottle', 'cold-cola-bottle', 40, 50, '600ml', 'cola_bottle_cold_drinks_1775267127949.png', 'Chilled soft drink to refresh your mood.'],
    [10, 'Fresh Orange Juice', 'fresh-orange-juice', 85, 110, '1l', 'cola_bottle_cold_drinks_1775267127949.png', '100% pure orange juice, no added preservatives.'],

    // Instant & Frozen Food (11)
    [11, 'Instant Masala Noodles', 'instant-masala-noodles', 60, 80, 'pack', 'maggi_noodles_instant_food_1775267146077.png', 'Quick and delicious multi-pack noodles.'],
    [11, 'Frozen Veggie Pizza', 'frozen-veggie-pizza', 249, 350, 'pc', 'maggi_noodles_instant_food_1775267146077.png', 'Ready to bake classic cheese and veg pizza.'],

    // Tea, Coffee & Milk Drinks (12)
    [12, 'Premium Loose Leaf Tea', 'premium-tea', 120, 160, '250g', 'tea_coffee_category_1775267200906.png', 'Strong and refreshing Assam tea for the perfect morning.'],
    [12, 'Roasted Arabica Coffee', 'roasted-coffee', 399, 550, '200g', 'tea_coffee_category_1775267200906.png', 'Specialty roasted coffee beans for coffee lovers.'],

    // Bakery & Biscuits (13)
    [13, 'Fresh Artisanal Bread', 'fresh-bread', 45, 60, 'pc', 'fresh_bread_bakery_1775267164869.png', 'Freshly baked artisanal bread with a thick crust.'],
    [13, 'Choco Chip Cookies', 'choco-chip-cookies', 80, 120, 'pack', 'fresh_bread_bakery_1775267164869.png', 'Melt-in-your-mouth cookies with real chocolate chips.'],

    // Sweet Tooth (14)
    [14, 'Assorted Mithai Box', 'assorted-mithai', 450, 600, '500g', 'sweet_tooth_category_1775267214914.png', 'A delicious selection of your favorite traditional sweets.'],
    [14, 'Dark Chocolate Bar', 'dark-chocolate', 99, 150, 'pc', 'sweet_tooth_category_1775267214914.png', 'Premium 75% dark chocolate for a rich experience.'],

    // Chicken, Meat & Fish (18)
    [18, 'Fresh Chicken Fillets', 'chicken-fillets', 240, 290, 'kg', 'chicken_meat_category_1775267232456.png', 'Superior quality fresh chicken. Handpicked daily.'],
    [18, 'Premium Mutton Chops', 'mutton-chops', 750, 850, 'kg', 'chicken_meat_category_1775267232456.png', 'Freshly sourced high-quality young lamb mutton.'],

    // Baby Care (21)
    [21, 'Gentle Baby Shampoo', 'baby-shampoo', 165, 220, '200ml', 'baby_care_set_demo_1775267256819.png', 'No-tears formula for your baby\'s delicate hair.'],
    [21, 'Soft Baby Diapers', 'baby-diapers', 399, 499, 'pack', 'baby_care_set_demo_1775267256819.png', 'Extra absorbent and ultra-soft for all-day comfort.'],

    // Cleaning Essentials (23)
    [23, 'Lemon Dishwash Liquid', 'dishwash-liquid', 45, 60, '500ml', 'cleaning_essentials_demo_set_1775267271170.png', 'Grease-cutting lemon power for sparkling dishes.'],
    [23, 'All-Purpose Floor Cleaner', 'floor-cleaner', 115, 150, '1l', 'cleaning_essentials_demo_set_1775267271170.png', 'Kills 99.9% germs and leaves a fresh fragrance.']
];

try {
    $stmt = $pdo->prepare("INSERT INTO dg_products 
    (category_id, name, slug, price, mrp, unit, unit_value, image, description, status, in_stock) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', 1)");

    $count = 0;
    foreach ($new_products as $p) {
        $img_path = '/assets/img/products/' . $p[6];
        $stmt->execute([
            $p[0], // category_id
            $p[1], // name
            $p[2], // slug
            $p[3], // price
            $p[4], // mrp
            $p[5], // unit
            null,  // unit_value
            $img_path, // image
            $p[7]  // description
        ]);
        $count++;
    }
    echo "✅ Successfully added $count extra demo products across missing categories.\n";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
