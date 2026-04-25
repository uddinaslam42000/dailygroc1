<?php
require 'includes/config.php';
$stmt = $pdo->query("DESC dg_invoices");
while($row = $stmt->fetch()) {
    echo $row['Field'] . "\n";
}
