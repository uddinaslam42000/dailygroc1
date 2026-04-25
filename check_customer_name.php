<?php
require 'includes/config.php';
$stmt = $pdo->query("DESC dg_invoices");
while($row = $stmt->fetch()) {
    if($row['Field'] == 'customer_name') {
        print_r($row);
    }
}
