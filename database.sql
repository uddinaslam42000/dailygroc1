-- Daily Groc - Database Export (Full Auth System)
-- Database: dailygroc
-- Created: March 14, 2026

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+05:30";

-- --------------------------------------------------------

--
-- Table structure for table `dg_users`
--

CREATE TABLE IF NOT EXISTS `dg_users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `profile_photo` varchar(255) DEFAULT NULL,
  `created_at` timestamp DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping sample data for `dg_users`
-- (Passwords are hashed using bcrypt: 'demo1234')
--

INSERT INTO `dg_users` (`name`, `email`, `password_hash`, `phone`) VALUES
('Aslam', 'aslam@example.com', '$2y$12$N9qo8uLOickgx2ZMRZoMyeIjZAgNo8U8y.y0n9n9n9n9n9n9n9n9n', '+919876543210');

-- --------------------------------------------------------

--
-- Table structure for table `dg_addresses`
--

CREATE TABLE IF NOT EXISTS `dg_addresses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `label` varchar(50) DEFAULT 'Home',
  `address_line_1` varchar(300) NOT NULL,
  `address_line_2` varchar(300) DEFAULT NULL,
  `city` varchar(100) DEFAULT '',
  `state` varchar(100) DEFAULT '',
  `pincode` varchar(10) DEFAULT '',
  `country` varchar(100) DEFAULT 'India',
  `is_default` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `dg_addresses_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `dg_users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping sample data for `dg_addresses`
--

INSERT INTO `dg_addresses` (`user_id`, `label`, `address_line_1`, `city`, `state`, `pincode`, `is_default`) VALUES
(1, 'Home', '123 Main St, Koramangala', 'Bangalore', 'Karnataka', '560034', 1),
(1, 'Office', '45 MG Road, Indiranagar', 'Bangalore', 'Karnataka', '560038', 0);

-- --------------------------------------------------------

--
-- Table structure for table `dg_categories`
--

CREATE TABLE IF NOT EXISTS `dg_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `icon` varchar(10) DEFAULT '',
  `image` varchar(255) DEFAULT '',
  `sort_order` int(11) DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Table structure for table `dg_products`
--

CREATE TABLE IF NOT EXISTS `dg_products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category_id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `slug` varchar(200) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `unit` varchar(50) DEFAULT 'kg',
  `rating` decimal(2,1) DEFAULT 4.0,
  `reviews_count` int(11) DEFAULT 0,
  `image` varchar(255) DEFAULT '',
  `description` text DEFAULT NULL,
  `in_stock` tinyint(1) DEFAULT 1,
  `created_at` timestamp DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `dg_products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `dg_categories` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `dg_orders`
--

CREATE TABLE IF NOT EXISTS `dg_orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `order_number` varchar(20) NOT NULL,
  `address_text` varchar(500) DEFAULT '',
  `delivery_type` enum('instant','scheduled') DEFAULT 'instant',
  `time_slot` varchar(50) DEFAULT '',
  `subtotal` decimal(10,2) DEFAULT 0.00,
  `delivery_fee` decimal(10,2) DEFAULT 0.00,
  `taxes` decimal(10,2) DEFAULT 0.00,
  `packaging` decimal(10,2) DEFAULT 9.00,
  `grand_total` decimal(10,2) DEFAULT 0.00,
  `payment_method` varchar(50) DEFAULT 'cod',
  `status` enum('placed','packed','on_way','delivered') DEFAULT 'placed',
  `created_at` timestamp DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_number` (`order_number`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `dg_orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `dg_users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `dg_order_items`
--

CREATE TABLE IF NOT EXISTS `dg_order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(200) NOT NULL,
  `quantity` int(11) DEFAULT 1,
  `price` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `dg_order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `dg_orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
