<?php
require 'e:\final23\Daily Groc\includes\config.php';
echo "Orders count: " . $pdo->query("SELECT COUNT(*) FROM dg_orders")->fetchColumn() . "\n";
echo "Products count: " . $pdo->query("SELECT COUNT(*) FROM dg_products")->fetchColumn() . "\n";
echo "Categories count: " . $pdo->query("SELECT COUNT(*) FROM dg_categories")->fetchColumn() . "\n";
echo "Home Sections count: " . $pdo->query("SELECT COUNT(*) FROM dg_for_you_blocks")->fetchColumn() . "\n";
echo "Last order created_at: " . $pdo->query("SELECT created_at FROM dg_orders ORDER BY created_at DESC LIMIT 1")->fetchColumn() . "\n";
