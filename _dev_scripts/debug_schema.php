<?php
require_once __DIR__ . '/includes/config.php';
$tables = ['dg_riders', 'dg_rider_earnings', 'dg_orders'];
foreach($tables as $t) {
    echo "--- $t ---\n";
    $stmt = $pdo->query("DESCRIBE $t");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
}
