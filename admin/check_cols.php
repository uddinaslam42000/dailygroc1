<?php
require_once __DIR__ . '/../includes/config.php';
$stmt = $pdo->query("SHOW COLUMNS FROM dg_vendor_withdrawals");
$cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach($cols as $c) {
    echo $c['Field'] . "\n";
}
