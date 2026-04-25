<?php
require 'includes/config.php';
$orders = $pdo->query("SELECT id, order_number, status FROM dg_orders ORDER BY id DESC LIMIT 5")->fetchAll();
print_r($orders);
