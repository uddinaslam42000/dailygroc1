<?php
require_once __DIR__ . '/includes/config.php';

try {
    $pdo->exec("ALTER TABLE dg_categories ADD COLUMN description TEXT AFTER name");
    echo "Column 'description' added successfully to dg_categories.";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), "Duplicate column name") !== false) {
        echo "Column 'description' already exists.";
    } else {
        echo "Error: " . $e->getMessage();
    }
}
?>
