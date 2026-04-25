<?php
require 'includes/config.php';
$stmt = $pdo->query("DESCRIBE dg_invoices");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
