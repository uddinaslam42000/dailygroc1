<?php
require 'includes/config.php';
echo "Total Products: " . $pdo->query('SELECT COUNT(*) FROM dg_products')->fetchColumn() . "\n";
echo "Products per Category:\n";
$stmt = $pdo->query("SELECT c.name, COUNT(p.id) as count FROM dg_categories c LEFT JOIN dg_products p ON c.id = p.category_id GROUP BY c.id");
while($row = $stmt->fetch()) {
    echo "{$row['name']}: {$row['count']}\n";
}
?>
