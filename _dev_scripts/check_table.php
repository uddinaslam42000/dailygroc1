<?php
require_once __DIR__ . '/includes/config.php';
$stmt = $pdo->query("DESCRIBE dg_rider_withdrawals");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
