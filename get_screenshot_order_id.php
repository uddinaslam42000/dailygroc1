<?php
require 'includes/config.php';
$stmt = $pdo->prepare("SELECT id FROM dg_orders WHERE order_number = ?");
$stmt->execute(['ODF96B1E2E']);
echo $stmt->fetchColumn();
