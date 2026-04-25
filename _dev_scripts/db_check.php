<?php
require_once __DIR__ . '/includes/config.php';
$stmt = $pdo->query("DESCRIBE dg_orders");
$cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach($cols as $col) {
    if ($col['Field'] == 'status') {
        echo "Status Type: " . $col['Type'] . "\n";
    }
}
?>
