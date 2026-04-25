<?php
require 'includes/config.php';
try {
    $pdo->exec("ALTER TABLE dg_delivery_offers ADD COLUMN discount_amount DECIMAL(10,2) DEFAULT 0.00");
    echo "Column added.";
} catch(Exception $e) { echo $e->getMessage(); }
