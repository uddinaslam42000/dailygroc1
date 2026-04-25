<?php
require 'includes/config.php';
$stmt = $pdo->prepare("SELECT invoice_number FROM dg_orders WHERE id = ?");
$stmt->execute([38]);
echo "Invoice Number: " . $stmt->fetchColumn() . "\n";
