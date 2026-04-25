<?php
require_once __DIR__ . '/includes/config.php';

$sql = "CREATE TABLE IF NOT EXISTS `dg_delivery_offers` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `category_id` int(11) DEFAULT NULL,
    `label` varchar(100) DEFAULT 'Special Offer',
    `title` varchar(255) NOT NULL,
    `min_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
    `image` varchar(255) DEFAULT '',
    `expiry_date` datetime DEFAULT NULL,
    `status` enum('active','inactive') DEFAULT 'active',
    `sort_order` int(11) DEFAULT 0,
    `created_at` timestamp DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `category_id` (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

try {
    $pdo->exec($sql);
    echo "Table 'dg_delivery_offers' created successfully!";
} catch (PDOException $e) {
    echo "Error creating table: " . $e->getMessage();
}
