<?php
require 'includes/config.php';

echo "--- Active Categories (Frontend Home) ---\n";
// This mimics the index.php query
$stmt = $pdo->query("SELECT id, name, sort_order FROM dg_categories WHERE status = 'active' ORDER BY sort_order LIMIT 12");
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "ID: {$row['id']} | Name: {$row['name']} | Sort: {$row['sort_order']}\n";
}

echo "\n--- Total Active Categories ---\n";
echo "Total: " . $pdo->query("SELECT COUNT(*) FROM dg_categories WHERE status = 'active'")->fetchColumn() . "\n";

echo "\n--- Pharma & Wellness Specifics ---\n";
$stmt = $pdo->query("SELECT * FROM dg_categories WHERE name LIKE '%Pharma%' OR id = 22");
$pharma = $stmt->fetch(PDO::FETCH_ASSOC);
if ($pharma) {
    print_r($pharma);
} else {
    echo "Not found.\n";
}
?>
