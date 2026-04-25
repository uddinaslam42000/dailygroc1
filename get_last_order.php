<?php
require 'includes/config.php';
$stmt = $pdo->query("SELECT id, order_number FROM dg_orders ORDER BY id DESC LIMIT 1");
$order = $stmt->fetch();
print_r($order);
