<?php
/**
 * Daily Groc — Database Setup & Seed Script
 * Run once: php setup.php
 */
$servername = "localhost";
$username   = "celerita_dailygroc";
$password   = "Aslam420001234567890";
$database   = "celerita_dailygroc";


try {
    // Note: In cPanel, the database is typically created via the control panel rather than SQL.
    // Connect directly to the specific database.
    $pdo = new PDO("mysql:host=$servername;dbname=$database;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Connected to Database `$database` successfully.\n";
} catch (PDOException $e) {
    die("Database setup failed: " . $e->getMessage());
}



// --- CREATE TABLES ---
$tables = [
    "CREATE TABLE IF NOT EXISTS dg_categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        slug VARCHAR(100) NOT NULL UNIQUE,
        icon VARCHAR(10) DEFAULT '',
        image VARCHAR(255) DEFAULT '',
        sort_order INT DEFAULT 0,
        status ENUM('active', 'inactive') DEFAULT 'active'
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS dg_products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        category_id INT NOT NULL,
        name VARCHAR(200) NOT NULL,
        slug VARCHAR(200) NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        unit VARCHAR(50) DEFAULT 'kg',
        rating DECIMAL(2,1) DEFAULT 4.0,
        reviews_count INT DEFAULT 0,
        image VARCHAR(255) DEFAULT '',
        description TEXT,
        in_stock TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (category_id) REFERENCES dg_categories(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS dg_users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(150) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        phone VARCHAR(20) NOT NULL UNIQUE,
        profile_photo VARCHAR(255) DEFAULT NULL,
        role ENUM('user', 'admin') DEFAULT 'user',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS dg_addresses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        label VARCHAR(50) DEFAULT 'Home',
        address_line_1 VARCHAR(300) NOT NULL,
        address_line_2 VARCHAR(300) DEFAULT NULL,
        city VARCHAR(100) DEFAULT '',
        state VARCHAR(100) DEFAULT '',
        pincode VARCHAR(10) DEFAULT '',
        country VARCHAR(100) DEFAULT 'India',
        is_default TINYINT(1) DEFAULT 0,
        FOREIGN KEY (user_id) REFERENCES dg_users(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS dg_orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT DEFAULT NULL,
        order_number VARCHAR(20) NOT NULL UNIQUE,
        address_text VARCHAR(500) DEFAULT '',
        delivery_type ENUM('instant','scheduled') DEFAULT 'instant',
        time_slot VARCHAR(50) DEFAULT '',
        subtotal DECIMAL(10,2) DEFAULT 0,
        delivery_fee DECIMAL(10,2) DEFAULT 0,
        taxes DECIMAL(10,2) DEFAULT 0,
        packaging DECIMAL(10,2) DEFAULT 9,
        grand_total DECIMAL(10,2) DEFAULT 0,
        payment_method VARCHAR(50) DEFAULT 'cod',
        status ENUM('placed','packed','on_way','delivered') DEFAULT 'placed',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES dg_users(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS dg_order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        product_id INT NOT NULL,
        product_name VARCHAR(200) NOT NULL,
        quantity INT DEFAULT 1,
        price DECIMAL(10,2) NOT NULL,
        FOREIGN KEY (order_id) REFERENCES dg_orders(id),
        FOREIGN KEY (product_id) REFERENCES dg_products(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS dg_banners (
        id INT AUTO_INCREMENT PRIMARY KEY,
        image VARCHAR(255) NOT NULL,
        title VARCHAR(200) DEFAULT '',
        subtitle VARCHAR(300) DEFAULT '',
        link VARCHAR(255) DEFAULT '',
        sort_order INT DEFAULT 0,
        status ENUM('active', 'inactive') DEFAULT 'active'
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
];

foreach ($tables as $sql) {
    if (preg_match('/IF NOT EXISTS\s+([a-zA-Z0-9_]+)/i', $sql, $matches)) {
        $tableName = $matches[1];
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
        $pdo->exec("DROP TABLE IF EXISTS `$tableName` ");
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    }
    $pdo->exec($sql);
}
echo "✅ Tables created.\n";

// --- SEED CATEGORIES ---
$cats = [
    ['Fresh Veggies',    'fresh-veggies',    '🥬', 1, 'active'],
    ['Fresh Fruits',     'fresh-fruits',     '🍎', 2, 'active'],
    ['Dairy & Eggs',     'dairy-eggs',       '🥛', 3, 'active'],
    ['Bakery',           'bakery',           '🍞', 4, 'active'],
    ['Meat & Seafood',   'meat-seafood',     '🍗', 5, 'active'],
    ['Snacks',           'snacks',           '🍿', 6, 'active'],
    ['Beverages',        'beverages',        '🥤', 7, 'active'],
    ['Spices & Masala',  'spices-masala',    '🌶️', 8, 'active'],
];

$stmt = $pdo->prepare("INSERT INTO dg_categories (name, slug, icon, sort_order, status) VALUES (?, ?, ?, ?, ?)");
foreach ($cats as $c) {
    $stmt->execute($c);
}
echo "✅ Categories seeded.\n";

// --- SEED PRODUCTS ---
$products = [
    [1, 'Fresh Tomatoes',      'fresh-tomatoes',      40,  'kg',    4.5, 89,  'Firm, ripe tomatoes perfect for sabzi and salads.'],
    [1, 'Green Capsicum',      'green-capsicum',      60,  'kg',    4.3, 56,  'Crunchy green bell peppers, great for stir-fry.'],
    [1, 'Organic Spinach',     'organic-spinach',     35,  'bunch', 4.7, 112, 'Farm-fresh organic palak, washed and ready.'],
    [1, 'Baby Potatoes',       'baby-potatoes',       30,  'kg',    4.4, 78,  'Small, tender potatoes ideal for duma loo.'],
    [2, 'Fresh Red Apples',    'fresh-red-apples',    180, 'kg',    4.8, 124, 'Premium Shimla apples, crisp and juicy.'],
    [2, 'Organic Bananas',     'organic-bananas',     60,  'dozen', 4.6, 203, 'Sweet and naturally ripened bananas.'],
    [3, 'Full Cream Milk',     'full-cream-milk',     68,  'litre', 4.7, 340, 'Fresh pasteurized full cream milk.'],
    [6, 'Masala Chips',        'masala-chips',        30,  'pack',  4.2, 312, 'Crunchy potato chips with tangy masala flavor.'],
];

$stmt = $pdo->prepare("INSERT INTO dg_products (category_id, name, slug, price, unit, rating, reviews_count, description) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
foreach ($products as $p) {
    $stmt->execute($p);
}
echo "✅ Products seeded.\n";

// --- SEED BANNERS ---
$banners = [
    ['https://images.unsplash.com/photo-1542838132-92c53300491e?q=80&w=2000', 'Fresh Groceries', 'Delivered to your doorstep in 15 minutes', '/category.php?slug=fresh-veggies', 1, 'active'],
    ['https://images.unsplash.com/photo-1543168256-418811576931?q=80&w=2000', 'Summer Fruits', 'Get up to 30% off on seasonal fruits', '/category.php?slug=fresh-fruits', 2, 'active'],
];

$stmt = $pdo->prepare("INSERT INTO dg_banners (image, title, subtitle, link, sort_order, status) VALUES (?, ?, ?, ?, ?, ?)");
foreach ($banners as $b) {
    $stmt->execute($b);
}
echo "✅ Banners seeded.\n";

// --- SEED DEMO USERS ---
$demo1Hash = password_hash('demo1234', PASSWORD_BCRYPT, ['cost' => 12]);
$demo2Hash = password_hash('admin123', PASSWORD_BCRYPT, ['cost' => 12]);

$stmt = $pdo->prepare("INSERT INTO dg_users (name, email, password_hash, phone, role) VALUES (?, ?, ?, ?, ?)");
$stmt->execute(['Aslam', 'aslam@example.com', $demo1Hash, '+919876543210', 'user']);
$stmt->execute(['Admin', 'admin@example.com', $demo2Hash, '+919999999999', 'admin']);

echo "✅ Demo users created.\n";


// Demo addresses
$pdo->exec("INSERT IGNORE INTO dg_addresses (user_id, label, address_line_1, city, state, pincode, is_default) VALUES 
(1, 'Home', '123 Main St, Koramangala', 'Bangalore', 'Karnataka', '560034', 1),
(1, 'Office', '45 MG Road, Indiranagar', 'Bangalore', 'Karnataka', '560038', 0)");

echo "✅ Demo user created (john@example.com / demo1234).\n";
echo "\n🎉 Setup complete! Your site is ready.\n";
if (php_sapi_name() === 'cli') {
    echo "Run: php -S localhost:8000\n";
}
