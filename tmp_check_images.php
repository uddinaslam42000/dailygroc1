<?php
require_once __DIR__ . '/includes/config.php';
$stmt = $pdo->query('SELECT id, name, image FROM dg_categories');
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC), JSON_PRETTY_PRINT);
