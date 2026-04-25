<?php
require 'includes/config.php';
function dump($table, $pdo) {
    echo "\n--- $table ---\n";
    $res = $pdo->query("DESCRIBE $table")->fetchAll(PDO::FETCH_ASSOC);
    foreach($res as $r) echo "{$r['Field']} ({$r['Type']})\n";
}
dump('dg_users', $pdo);
dump('dg_riders', $pdo);
dump('dg_orders', $pdo);
?>
