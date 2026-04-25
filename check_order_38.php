<?php
require 'includes/config.php';
$stmt = $pdo->prepare("SELECT * FROM dg_orders WHERE id = ?");
$stmt->execute([38]);
print_r($stmt->fetch());
