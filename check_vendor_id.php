<?php
require 'includes/config.php';
$stmt = $pdo->query("DESC dg_invoices");
while($row = $stmt->fetch()) {
    if($row['Field'] == 'vendor_id') {
        print_r($row);
    }
}
