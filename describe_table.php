<?php
include 'includes/config.php';
$table = $_GET['table'] ?? 'dg_vendors';
try {
    $stmt = $pdo->query("DESCRIBE $table");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo json_encode($row) . PHP_EOL;
    }
} catch (Exception $e) {
    echo $e->getMessage();
}
