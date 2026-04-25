<?php
require 'includes/config.php';
$stmt = $pdo->query("DESC dg_orders");
while($row = $stmt->fetch()) {
    if($row['Field'] == 'id') {
        print_r($row);
    }
}
