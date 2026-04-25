<?php
require 'includes/config.php';

try {
    $pdo->exec("ALTER TABLE dg_users ADD COLUMN session_token VARCHAR(255) DEFAULT NULL");
    echo "Column 'session_token' successfully added to 'dg_users'.\n";
} catch (PDOException $e) {
    if ($e->getCode() == '42S21') {
        echo "Column 'session_token' already exists.\n";
    } else {
        echo "Error: " . $e->getMessage() . "\n";
    }
}
