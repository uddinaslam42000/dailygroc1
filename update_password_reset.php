<?php
require 'includes/config.php';

try {
    $pdo->exec("ALTER TABLE dg_users ADD COLUMN reset_token VARCHAR(255) DEFAULT NULL, ADD COLUMN reset_expiry DATETIME DEFAULT NULL");
    echo "Columns 'reset_token' and 'reset_expiry' successfully added to 'dg_users'.\n";
} catch (PDOException $e) {
    if ($e->getCode() == '42S21') {
        echo "Columns already exist.\n";
    } else {
        echo "Error: " . $e->getMessage() . "\n";
    }
}
