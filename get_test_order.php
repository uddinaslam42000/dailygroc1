<?php
require 'includes/config.php';
$order = $pdo->query("SELECT o.id, o.order_number, u.email as user_email 
                    FROM dg_orders o 
                    JOIN dg_users u ON o.user_id = u.id 
                    WHERE o.rider_id IS NOT NULL 
                    LIMIT 1")->fetch();

if ($order) {
    echo "Track Order ID: " . $order['id'] . "\n";
    echo "Order Number: " . $order['order_number'] . "\n";
    echo "Customer Email: " . $order['user_email'] . "\n";
} else {
    echo "No order found with an assigned rider.\n";
}
