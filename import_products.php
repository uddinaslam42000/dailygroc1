<?php
require 'includes/config.php';

$sqlFile = 'c:/Users/HP/Downloads/dg_products.sql';
if (!file_exists($sqlFile)) {
    die("SQL file not found.");
}

$sql = file_get_contents($sqlFile);

// Remove CREATE TABLE and ALTER TABLE parts to only get INSERTs
preg_match_all('/INSERT INTO `dg_products`.*?;/s', $sql, $matches);

if (empty($matches[0])) {
    die("No INSERT statements found.");
}

try {
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    $pdo->exec("TRUNCATE TABLE dg_products");
    
    $count = 0;
    foreach ($matches[0] as $insert) {
        $pdo->exec($insert);
        $count++;
    }
    
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    echo "✅ Successfully imported $count batches of products.\n";
} catch (Exception $e) {
    echo "❌ Error during import: " . $e->getMessage() . "\n";
}
?>
