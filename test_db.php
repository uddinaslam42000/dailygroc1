<?php
require 'includes/config.php';

echo "--- Categories ---\n";
$stmt = $pdo->query("SELECT id, name FROM dg_categories");
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "ID: {$row['id']} | Name: {$row['name']}\n";
}

echo "\n--- Product Columns ---\n";
$stmt = $pdo->query("SHOW COLUMNS FROM dg_products");
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "Field: {$row['Field']}\n";
}
?>
