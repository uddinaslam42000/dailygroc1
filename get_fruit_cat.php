<?php
require 'includes/config.php';
try {
    $stmt = $pdo->query("SELECT id FROM dg_categories WHERE name LIKE '%Fruit%' OR slug = 'fruits' LIMIT 1");
    $cat = $stmt->fetch();
    if ($cat) echo 'CAT_ID:' . $cat['id'];
    else echo 'NOT_FOUND';
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage();
}
?>
