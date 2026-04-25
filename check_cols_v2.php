<?php
require 'includes/config.php';
$stmt = $pdo->query("DESC dg_invoices");
$cols = $stmt->fetchAll(PDO::FETCH_COLUMN);
echo implode(", ", $cols) . "\n";
