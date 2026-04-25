<?php
require_once __DIR__ . '/includes/config.php';
$stmt = $pdo->query('DESCRIBE dg_orders');
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
