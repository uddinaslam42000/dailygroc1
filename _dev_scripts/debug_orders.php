<?php
require_once 'includes/config.php';
$stmt = $pdo->query("SHOW COLUMNS FROM dg_orders");
$columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
echo implode(", ", $columns);
?>
