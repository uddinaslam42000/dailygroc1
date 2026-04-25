<?php
require 'includes/config.php';
try {
    $stmt = $pdo->query("SELECT id, title FROM dg_delivery_offers");
    foreach ($stmt->fetchAll() as $row) {
        if (preg_match('/get (\d+)\s+off/i', $row['title'], $matches)) {
            $discount = (float)$matches[1];
            $pdo->prepare("UPDATE dg_delivery_offers SET discount_amount = ? WHERE id = ?")
                ->execute([$discount, $row['id']]);
            echo "Updated ID " . $row['id'] . " to " . $discount . "\n";
        }
    }
} catch (Exception $e) { echo $e->getMessage(); }
