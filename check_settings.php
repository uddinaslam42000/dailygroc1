<?php
require_once __DIR__ . '/includes/config.php';
$stmt = $pdo->query("SELECT * FROM dg_settings");
$settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
echo json_encode($settings, JSON_PRETTY_PRINT);
?>
