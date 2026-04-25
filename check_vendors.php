<?php
require_once 'includes/config.php';
try {
    $stmt = $pdo->query("SELECT * FROM dg_vendors");
    $vendors = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach($vendors as $v) {
        echo "ID: {$v['id']} | Name: {$v['shop_name']} | Email: {$v['email']}\n";
    }
} catch (Exception $e) {
    echo $e->getMessage();
}
