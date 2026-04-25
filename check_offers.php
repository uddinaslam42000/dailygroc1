<?php
require 'includes/config.php';
try {
    $stmt = $pdo->query("SELECT * FROM dg_delivery_offers");
    echo json_encode($stmt->fetchAll());
} catch(Exception $e) { echo $e->getMessage(); }
