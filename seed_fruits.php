<?php
require 'includes/config.php';
$fruit_cat_id = 1;

$fruits = [
    [
        'name' => 'Premium Alphonso Mango (Hapus)',
        'slug' => 'premium-alphonso-mango-' . time(),
        'price' => 599,
        'mrp' => 799,
        'unit' => '6 units (1 box)',
        'description' => 'The King of Mangoes! Naturally ripened, sweet, and pulpy Alphonso mangoes from Ratnagiri. Rich in flavor and aroma.',
        'image' => 'https://images.unsplash.com/photo-1553279768-865429fa0078?auto=format&fit=crop&q=80&w=400'
    ],
    [
        'name' => 'Crispy Royal Gala Apples',
        'slug' => 'royal-gala-apples-' . time(),
        'price' => 189,
        'mrp' => 240,
        'unit' => '1 kg',
        'description' => 'Sweet, crunchy, and juicy Royal Gala apples imported from New Zealand. Perfect for snacking or salads.',
        'image' => 'https://images.unsplash.com/photo-1560806887-1e4cd0b6bcd6?auto=format&fit=crop&q=80&w=400'
    ],
    [
        'name' => 'Fresh Cavendish Bananas',
        'slug' => 'cavendish-bananas-' . time(),
        'price' => 55,
        'mrp' => 80,
        'unit' => '1 dozen',
        'description' => 'High-quality ripe Cavendish bananas. Excellent source of potassium and instant energy.',
        'image' => 'https://images.unsplash.com/photo-1571771894821-ce9b6c11b08e?auto=format&fit=crop&q=80&w=400'
    ],
    [
        'name' => 'Sweet Seedless Green Grapes',
        'slug' => 'green-grapes-seedless-' . time(),
        'price' => 120,
        'mrp' => 160,
        'unit' => '500g',
        'description' => 'Firm, sweet, and juicy seedless green grapes. Hand-picked for the best quality.',
        'image' => 'https://images.unsplash.com/photo-1537640538966-79f369b4018f?auto=format&fit=crop&q=80&w=400'
    ],
    [
        'name' => 'Organic Nagpur Orange',
        'slug' => 'nagpur-orange-' . time(),
        'price' => 95,
        'mrp' => 130,
        'unit' => '1 kg',
        'description' => 'Famous Nagpur oranges known for their sweet-tangy flavor and juicy segments.',
        'image' => 'https://images.unsplash.com/photo-1582979512210-99b6a53386f9?auto=format&fit=crop&q=80&w=400'
    ],
    [
        'name' => 'Fresh Thai Guava (Large)',
        'slug' => 'thai-guava-' . time(),
        'price' => 85,
        'mrp' => 110,
        'unit' => '2 units (approx 1kg)',
        'description' => 'Large, crunchy Thai guavas with white flesh. High in Vitamin C and fiber.',
        'image' => 'https://images.unsplash.com/photo-1539733108189-98285c54483e?auto=format&fit=crop&q=80&w=400'
    ],
    [
        'name' => 'Ripe Golden Pineapple',
        'slug' => 'golden-pineapple-' . time(),
        'price' => 75,
        'mrp' => 100,
        'unit' => '1 unit (approx 1.2kg)',
        'description' => 'Sweet and aromatic Golden Pineapple. Peeled and sliced for your convenience or whole.',
        'image' => 'https://images.unsplash.com/photo-1550258114-68bd2a48cc93?auto=format&fit=crop&q=80&w=400'
    ],
    [
        'name' => 'Premium Kiwifruit (Imported)',
        'slug' => 'kiwi-fruit-premium-' . time(),
        'price' => 149,
        'mrp' => 200,
        'unit' => '3 units',
        'description' => 'Zesty and vitamin-rich Green Kiwi imported from New Zealand. Perfect for immunity boost.',
        'image' => 'https://images.unsplash.com/photo-1585059895312-70c7976f66ee?auto=format&fit=crop&q=80&w=400'
    ],
    [
        'name' => 'Fresh Pomegranate (Anar)',
        'slug' => 'pomegranate-fresh-' . time(),
        'price' => 220,
        'mrp' => 280,
        'unit' => '1 kg',
        'description' => 'Deep red, juicy pomegranate pearls. Rich in antioxidants and health benefits.',
        'image' => 'https://images.unsplash.com/photo-1615484477778-ca3b77940c25?auto=format&fit=crop&q=80&w=400'
    ],
    [
        'name' => 'Dragon Fruit (White Flesh)',
        'slug' => 'dragon-fruit-white-' . time(),
        'price' => 89,
        'mrp' => 120,
        'unit' => '1 unit',
        'description' => 'Exotic Dragon Fruit with a unique look and mild sweet taste. Great for smoothie bowls.',
        'image' => 'https://images.unsplash.com/photo-1527325241571-080c430e6052?auto=format&fit=crop&q=80&w=400'
    ],
    [
        'name' => 'Organic Fresh Blueberries',
        'slug' => 'blueberries-organic-' . time(),
        'price' => 299,
        'mrp' => 450,
        'unit' => '125g pack',
        'description' => 'Premium, hand-picked blueberries. Bursting with flavor and antioxidants.',
        'image' => 'https://images.unsplash.com/photo-1498557850523-fd3d118b962e?auto=format&fit=crop&q=80&w=400'
    ],
    [
        'name' => 'Sweet Papaya (Large)',
        'slug' => 'papaya-ripe-' . time(),
        'price' => 60,
        'mrp' => 90,
        'unit' => '1 unit (approx 1.5kg)',
        'description' => 'Sweet, fully ripe papaya. Excellent for digestion and skin health.',
        'image' => 'https://images.unsplash.com/photo-1526318896980-cf78c088247c?auto=format&fit=crop&q=80&w=400'
    ],
    [
        'name' => 'Green Coconut (Water Coconut)',
        'slug' => 'green-coconut-' . time(),
        'price' => 50,
        'mrp' => 70,
        'unit' => '1 unit',
        'description' => 'Fresh Green Coconut with sweet and refreshing water. Pure natural hydration.',
        'image' => 'https://images.unsplash.com/photo-1523671116112-9c1694f9d84c?auto=format&fit=crop&q=80&w=400'
    ],
    [
        'name' => 'Premium Custard Apple (Sitaphal)',
        'slug' => 'custard-apple-sitaphal-' . time(),
        'price' => 180,
        'mrp' => 240,
        'unit' => '1 kg',
        'description' => 'Creamy and sweet Custard Apples. Naturally grown and perfectly ripened.',
        'image' => 'https://images.unsplash.com/photo-1595475253510-2751416629de?auto=format&fit=crop&q=80&w=400'
    ],
    [
        'name' => 'Fresh Watermelon (Kiran)',
        'slug' => 'watermelon-kiran-' . time(),
        'price' => 45,
        'mrp' => 70,
        'unit' => '1 unit (approx 3kg)',
        'description' => 'Sweet and juicy Kiran watermelon. Perfectly chilled for summer refreshment.',
        'image' => 'https://images.unsplash.com/photo-1587049352846-4a222e784d38?auto=format&fit=crop&q=80&w=400'
    ],
    [
        'name' => 'Red Grapes (Imported)',
        'slug' => 'red-grapes-imported-' . time(),
        'price' => 240,
        'mrp' => 320,
        'unit' => '500g',
        'description' => 'Large, firm, and seedless red grapes imported for superior quality and sweetness.',
        'image' => 'https://images.unsplash.com/photo-1596333522248-10186b2803d5?auto=format&fit=crop&q=80&w=400'
    ],
    [
        'name' => 'Fresh Strawberries',
        'slug' => 'strawberries-fresh-' . time(),
        'price' => 140,
        'mrp' => 220,
        'unit' => '200g pack',
        'description' => 'Farm-fresh, bright red strawberries. Sweet and slightly tangy, perfect for desserts.',
        'image' => 'https://images.unsplash.com/photo-1464965911861-746a04b4bca6?auto=format&fit=crop&q=80&w=400'
    ],
    [
        'name' => 'Muskmelon (Kharbuja)',
        'slug' => 'muskmelon-fresh-' . time(),
        'price' => 55,
        'mrp' => 85,
        'unit' => '1 unit (approx 1kg)',
        'description' => 'Aromatic and sweet Muskmelon. High water content, great for hydration.',
        'image' => 'https://images.unsplash.com/photo-1571575173700-afb9492e6a70?auto=format&fit=crop&q=80&w=400'
    ],
    [
        'name' => 'Imported Navel Oranges',
        'slug' => 'navel-orange-imported-' . time(),
        'price' => 160,
        'mrp' => 220,
        'unit' => '1 kg',
        'description' => 'Seedless Navel oranges imported for their high juice content and easy-to-peel skin.',
        'image' => 'https://images.unsplash.com/photo-1547514701-42782101795e?auto=format&fit=crop&q=80&w=400'
    ],
    [
        'name' => 'Fresh Sapota (Chikoo)',
        'slug' => 'sapota-chikoo-' . time(),
        'price' => 70,
        'mrp' => 100,
        'unit' => '1 kg',
        'description' => 'Ripe and brown Sapota with a sweet, grainy texture. Naturally energetic.',
        'image' => 'https://images.unsplash.com/photo-1591073113125-e46713c829ed?auto=format&fit=crop&q=80&w=400'
    ]
];

$stmt = $pdo->prepare("INSERT INTO dg_products (category_id, name, slug, price, mrp, unit, description, image, rating, reviews_count) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

echo "Starting Import... \n";
foreach ($fruits as $f) {
    try {
        $rating = round(4 + (rand(0, 9) / 10), 1);
        $reviews = rand(50, 500);
        $stmt->execute([
            $fruit_cat_id, 
            $f['name'], 
            $f['slug'], 
            $f['price'], 
            $f['mrp'], 
            $f['unit'], 
            $f['description'], 
            $f['image'],
            $rating,
            $reviews
        ]);
        echo "Added: " . $f['name'] . "\n";
    } catch (Exception $e) {
        echo "Error adding " . $f['name'] . ": " . $e->getMessage() . "\n";
    }
}
echo "Import Complete.";
?>
