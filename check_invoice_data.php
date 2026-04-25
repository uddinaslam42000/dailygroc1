<?php
require 'includes/config.php';
$stmt = $pdo->prepare("SELECT * FROM dg_invoices WHERE order_id = ?");
$stmt->execute([38]);
$invoice = $stmt->fetchAll();
print_r($invoice);
