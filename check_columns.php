<?php
require 'includes/config.php';
$res = $pdo->query("SHOW COLUMNS FROM dg_invoices");
while($row = $res->fetch()) {
    echo $row['Field'] . " - " . $row['Type'] . " - " . $row['Null'] . "\n";
}
