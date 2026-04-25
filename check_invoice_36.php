<?php
require 'includes/config.php';
$stmt = $pdo->prepare("SELECT * FROM dg_invoices WHERE order_id = ?");
$stmt->execute([36]);
print_r($stmt->fetchAll());
