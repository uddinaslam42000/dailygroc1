<?php
$try_configs = [
    ['host' => 'localhost', 'user' => 'root', 'pass' => '', 'db' => 'dailygroc'],
    ['host' => 'localhost', 'user' => 'root', 'pass' => '', 'db' => 'celerita_dailygroc'],
];

foreach ($try_configs as $c) {
    try {
        $pdo = new PDO("mysql:host={$c['host']};charset=utf8mb4", $c['user'], $c['pass']);
        echo "SUCCESS: Connected as {$c['user']} to host {$c['host']}\n";
        $stmt = $pdo->query("SHOW DATABASES");
        while ($row = $stmt->fetch()) {
            echo " - DB: " . $row[0] . "\n";
        }
        break;
    } catch (Exception $e) {
        echo "FAILED: {$c['user']} / {$c['host']} - " . $e->getMessage() . "\n";
    }
}
