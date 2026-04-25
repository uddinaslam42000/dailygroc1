<?php
require 'includes/config.php';
try {
    $pdo->exec("UPDATE dg_delivery_offers SET discount_amount = 399 WHERE id = 1");
    echo "Updated it.";
} catch(Exception $e) { echo $e->getMessage(); }
