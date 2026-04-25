<?php
require_once __DIR__ . '/../includes/config.php';
$stmt = $pdo->query("SHOW COLUMNS FROM dg_vendors");
foreach($stmt->fetchAll(PDO::FETCH_ASSOC) as $c) echo $c['Field'] . "\n";
