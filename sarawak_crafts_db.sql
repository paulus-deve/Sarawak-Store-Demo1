-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 15, 2026 at 06:10 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sarawak_crafts_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_audit_logs`
--

CREATE TABLE `admin_audit_logs` (
  `audit_id` int(10) UNSIGNED NOT NULL,
  `admin_user_id` int(10) UNSIGNED NOT NULL,
  `action_type` enum('PRICE_CHANGE','STOCK_CHANGE','ORDER_STATUS_CHANGE','PRODUCT_CREATE','PRODUCT_UPDATE','CATEGORY_MANAGE','MEMBER_STATUS_CHANGE') NOT NULL,
  `target_table` varchar(50) NOT NULL,
  `target_id` varchar(50) NOT NULL,
  `old_value` varchar(255) DEFAULT NULL,
  `new_value` varchar(255) DEFAULT NULL,
  `details` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin_audit_logs`
--

INSERT INTO `admin_audit_logs` (`audit_id`, `admin_user_id`, `action_type`, `target_table`, `target_id`, `old_value`, `new_value`, `details`, `created_at`) VALUES
(1, 1, 'ORDER_STATUS_CHANGE', 'orders', '1', 'Processing', 'Completed', 'Initial seeded order marked as Completed for analytics verification', '2026-12-08 03:12:23'),
(2, 1, 'STOCK_CHANGE', 'categories', '2', 'Beadwork & Jewellery', 'Beadwork & Jewellery', 'Updated category ID 2', '2026-12-08 16:08:15'),
(3, 1, 'STOCK_CHANGE', 'products', '22', '50', '55', 'Updated stock for \"Sarawak Heritage Coaster Quartette\" (ID 22)', '2026-12-08 16:17:11');

-- --------------------------------------------------------

--
-- Table structure for table `cart_items`
--

CREATE TABLE `cart_items` (
  `cart_item_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `session_token` varchar(128) NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `description` varchar(1000) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `name`, `slug`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Pua Kumbu & Textiles', 'pua-kumbu-textiles', 'Handwoven ceremonial cloths, table runners, and traditional textiles inspired by Iban and Sarawak heritage motifs.', 1, '2026-12-08 03:12:23', '2026-12-08 03:12:23'),
(2, 'Beadwork & Jewellery', 'beadwork-jewellery', 'Intricate Orang Ulu and Sarawak beadwork necklaces, bracelets, earrings, and traditional accessories.', 1, '2026-12-08 03:12:23', '2026-12-08 03:12:23'),
(3, 'Woven Baskets & Rattan', 'woven-baskets-rattan', 'Handcrafted rattan, bamboo, and bemban baskets, mats, and everyday storage pieces made by local weavers.', 1, '2026-12-08 03:12:23', '2026-12-08 03:12:23'),
(4, 'Wood Carvings & Pottery', 'wood-carvings-pottery', 'Hand-carved belian and hardwood sculptures, masks, and traditional Sarawak stoneware and pottery.', 1, '2026-12-08 03:12:23', '2026-12-08 03:12:23'),
(5, 'Heritage Souvenirs & Keepsakes', 'heritage-souvenirs-keepsakes', 'Compact cultural keepsakes, bookmarks, keychains, and gift items celebrating Sarawak traditions.', 1, '2026-12-08 03:12:23', '2026-12-08 03:12:23');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `order_id` int(10) UNSIGNED NOT NULL,
  `order_number` varchar(30) NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `status` enum('Cart','Pending Payment','Confirmed','Processing','Completed','Cancelled','Failed') NOT NULL DEFAULT 'Pending Payment',
  `subtotal_amount` decimal(8,2) NOT NULL,
  `shipping_fee` decimal(6,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(8,2) NOT NULL,
  `shipping_address` varchar(200) NOT NULL,
  `shipping_postcode` char(5) NOT NULL,
  `shipping_city` varchar(80) NOT NULL,
  `shipping_state` varchar(60) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`order_id`, `order_number`, `user_id`, `status`, `subtotal_amount`, `shipping_fee`, `total_amount`, `shipping_address`, `shipping_postcode`, `shipping_city`, `shipping_state`, `created_at`, `updated_at`) VALUES
(1, 'SWK-2026-0001', 2, 'Completed', 247.90, 10.00, 257.90, 'Lot 12, Jalan Muara Tuang, 94300 Kota Samarahan', '94300', 'Kota Samarahan', 'Sarawak', '2026-12-08 03:12:23', '2026-12-08 03:12:23');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `order_item_id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `product_name_snapshot` varchar(100) NOT NULL,
  `unit_price` decimal(7,2) NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `line_total` decimal(8,2) NOT NULL
) ;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`order_item_id`, `order_id`, `product_id`, `product_name_snapshot`, `unit_price`, `quantity`, `line_total`) VALUES
(1, 1, 1, 'Pua Kumbu Table Runner', 189.90, 1, 189.90),
(2, 1, 3, 'Sarawak Motif Woven Cushion Cover', 58.00, 1, 58.00);

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `payment_id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `transaction_ref` varchar(64) NOT NULL,
  `amount_paid` decimal(8,2) NOT NULL,
  `payment_status` enum('Pending','Paid','Failed','Refunded') NOT NULL DEFAULT 'Pending',
  `receipt_emailed` tinyint(1) NOT NULL DEFAULT 0,
  `paid_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`payment_id`, `order_id`, `payment_method`, `transaction_ref`, `amount_paid`, `payment_status`, `receipt_emailed`, `paid_at`, `created_at`) VALUES
(1, 1, 'Dummy Bank / E-Wallet', 'TXN-SWK-900001', 257.90, 'Paid', 1, '2026-12-08 03:12:23', '2026-12-08 03:12:23');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `product_id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `description` varchar(1000) NOT NULL,
  `price` decimal(7,2) NOT NULL,
  `stock` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `image_path` varchar(255) NOT NULL,
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`product_id`, `category_id`, `name`, `slug`, `description`, `price`, `stock`, `image_path`, `is_available`, `created_at`, `updated_at`) VALUES
(1, 1, 'Pua Kumbu Table Runner', 'pua-kumbu-table-runner', 'Handwoven cotton table runner featuring traditional Sarawak geometric motifs in deep crimson and indigo tones.', 189.90, 18, 'pua-kumbu-01.webp', 1, '2026-12-08 03:12:23', '2026-12-08 03:12:23'),
(2, 1, 'Engkeramba Ceremonial Pua Kumbu Throw', 'engkeramba-ceremonial-pua-kumbu-throw', 'Detailed heritage textile piece woven with natural dye-inspired patterns suitable for wall display or throws.', 420.00, 7, 'pua-kumbu-02.webp', 1, '2026-12-08 03:12:23', '2026-12-08 03:12:23'),
(3, 1, 'Sarawak Motif Woven Cushion Cover', 'sarawak-motif-woven-cushion-cover', 'Textured cushion cover crafted from traditional Sarawak woven fabric with concealed zipper closure.', 58.00, 35, 'pua-kumbu-03.webp', 1, '2026-12-08 03:12:23', '2026-12-08 03:12:23'),
(4, 1, 'Kain Tenunan Sarawak Scarf', 'kain-tenunan-sarawak-scarf', 'Lightweight handwoven shawl showcasing subtle ethnic borders for formal wear or travel keepsakes.', 95.00, 22, 'pua-kumbu-04.webp', 1, '2026-12-08 03:12:23', '2026-12-08 03:12:23'),
(5, 2, 'Orang Ulu Beaded Choker Necklace', 'orang-ulu-beaded-choker-necklace', 'Hand-strung glass bead choker featuring classic Sarawak diamond and floral motifs with secure clasp.', 75.00, 25, 'beadwork-01.webp', 1, '2026-12-08 03:12:23', '2026-12-08 03:12:23'),
(6, 2, 'Kenyah Multi-Strand Bead Bracelet', 'kenyah-multi-strand-bead-bracelet', 'Colorful handcrafted bead bracelet made by local artisans using vibrant seed beads and traditional patterns.', 34.50, 48, 'beadwork-02.webp', 1, '2026-12-08 03:12:23', '2026-12-08 03:12:23'),
(7, 2, 'Borneo Heritage Beaded Earrings', 'borneo-heritage-beaded-earrings', 'Lightweight dangle earrings crafted with intricate beadwork inspired by traditional Sarawak adornment.', 28.00, 40, 'beadwork-03.webp', 1, '2026-12-08 03:12:23', '2026-12-08 03:12:23'),
(8, 2, 'Royal Hornbill Beaded Pendant Set', 'royal-hornbill-beaded-pendant-set', 'Statement beaded pendant paired with matching stud earrings celebrating Sarawak cultural symbolism.', 89.00, 12, 'beadwork-04.webp', 1, '2026-12-08 03:12:23', '2026-12-08 03:12:23'),
(9, 3, 'Penan Handwoven Rattan Market Basket', 'penan-handwoven-rattan-market-basket', 'Sturdy open-weave rattan basket ideal for market trips, picnics, or warm home storage solutions.', 68.00, 30, 'woven-01.webp', 1, '2026-12-08 03:12:23', '2026-12-08 03:12:23'),
(10, 3, 'Bemban Covered Storage Box Set', 'bemban-covered-storage-box-set', 'Set of two tightly woven bemban baskets with fitted lids for organizing crafts, linens, or accessories.', 112.00, 14, 'woven-02.webp', 1, '2026-12-08 03:12:23', '2026-12-08 03:12:23'),
(11, 3, 'Sarawak Rattan Serving Tray', 'sarawak-rattan-serving-tray', 'Circular hand-plaited rattan tray with braided rim designed for serving tea, snacks, or table decor.', 49.90, 27, 'woven-03.webp', 1, '2026-12-08 03:12:23', '2026-12-08 03:12:23'),
(12, 3, 'Woven Pandan Picnic Mat', 'woven-pandan-picnic-mat', 'Foldable mat woven from dried leaves with patterned trim, easy to roll up and carry anywhere.', 54.00, 20, 'woven-04.webp', 1, '2026-12-08 03:12:23', '2026-12-08 03:12:23'),
(13, 3, 'Miniature Woven Rattan Backpack', 'miniature-woven-rattan-backpack', 'Compact decorative and light-carry woven backpack blending traditional basketry with modern form.', 84.00, 9, 'woven-05.webp', 1, '2026-12-08 03:12:23', '2026-12-08 03:12:23'),
(14, 4, 'Hand-Carved Hornbill Wood Sculpture', 'hand-carved-hornbill-wood-sculpture', 'Detailed wooden carving of Sarawak iconic hornbill finished with smooth natural wood polish.', 165.00, 11, 'carving-01.webp', 1, '2026-12-08 03:12:23', '2026-12-08 03:12:23'),
(15, 4, 'Traditional Sarawak Wooden Mask', 'traditional-sarawak-wooden-mask', 'Hand-chiseled decorative wall mask featuring expressive carved relief and earthy natural tones.', 135.00, 8, 'carving-02.webp', 1, '2026-12-08 03:12:23', '2026-12-08 03:12:23'),
(16, 4, 'Sarawak Glazed Ceramic Tea Jar', 'sarawak-glazed-ceramic-tea-jar', 'Wheel-thrown ceramic canister with snug lid and glaze finish suited for dry tea leaves or pantry goods.', 64.00, 24, 'pottery-01.webp', 1, '2026-12-08 03:12:23', '2026-12-08 03:12:23'),
(17, 4, 'Terracotta Heritage Planter Pot', 'terracotta-heritage-planter-pot', 'Hand-formed clay planter with subtle incised bands for indoor plants, succulents, or herbs.', 42.00, 32, 'pottery-02.webp', 1, '2026-12-08 03:12:23', '2026-12-08 03:12:23'),
(18, 4, 'Carved Hardwood Desk Pen Holder', 'carved-hardwood-desk-pen-holder', 'Solid wood desk organizer carved with traditional border motifs for stationery and daily essentials.', 38.00, 29, 'carving-03.webp', 1, '2026-12-08 03:12:23', '2026-12-08 03:12:23'),
(19, 5, 'Pua Motif Woven Bookmark Set', 'pua-motif-woven-bookmark-set', 'Pack of three woven fabric bookmarks with tassels featuring classic Sarawak textile patterns.', 18.00, 75, 'souvenir-01.webp', 1, '2026-12-08 03:12:23', '2026-12-08 03:12:23'),
(20, 5, 'Sarawak Beaded Keychain Charm', 'sarawak-beaded-keychain-charm', 'Small handcrafted beaded keyring make an easy travel souvenir for friends, family, or colleagues.', 15.50, 90, 'souvenir-02.webp', 1, '2026-12-08 03:12:23', '2026-12-08 03:12:23'),
(21, 5, 'Mini Wooden Perisai Shield Magnet', 'mini-wooden-perisai-shield-magnet', 'Miniature carved shield fridge magnet inspired by traditional Sarawak warrior motifs.', 14.00, 65, 'souvenir-03.webp', 1, '2026-12-08 03:12:23', '2026-12-08 03:12:23'),
(22, 5, 'Sarawak Heritage Coaster Quartette', 'sarawak-heritage-coaster-quartette', 'Set of four cork-backed coasters decorated with cultural motifs from across Sarawak communities.', 26.00, 55, 'souvenir-04.webp', 1, '2026-12-08 03:12:23', '2026-12-08 16:17:11');

-- --------------------------------------------------------

--
-- Table structure for table `product_tags`
--

CREATE TABLE `product_tags` (
  `tag_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(50) NOT NULL,
  `slug` varchar(60) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_tags`
--

INSERT INTO `product_tags` (`tag_id`, `name`, `slug`) VALUES
(1, 'Handmade', 'handmade'),
(2, 'Gift Ready', 'gift-ready'),
(3, 'Heritage Motif', 'heritage-motif'),
(4, 'Eco Friendly', 'eco-friendly'),
(5, 'Home Decor', 'home-decor');

-- --------------------------------------------------------

--
-- Table structure for table `product_tag_map`
--

CREATE TABLE `product_tag_map` (
  `product_id` int(10) UNSIGNED NOT NULL,
  `tag_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_tag_map`
--

INSERT INTO `product_tag_map` (`product_id`, `tag_id`) VALUES
(1, 1),
(1, 3),
(1, 5),
(2, 1),
(2, 3),
(5, 1),
(5, 2),
(5, 3),
(9, 1),
(9, 4),
(14, 1),
(14, 2),
(14, 5),
(19, 2),
(19, 3),
(20, 1),
(20, 2);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `contact_number` varchar(20) NOT NULL,
  `delivery_address` varchar(200) NOT NULL,
  `postcode` char(5) NOT NULL,
  `city` varchar(80) NOT NULL,
  `state` varchar(60) NOT NULL,
  `role` enum('member','admin') NOT NULL DEFAULT 'member',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `email`, `password_hash`, `contact_number`, `delivery_address`, `postcode`, `city`, `state`, `role`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Dayang Nurul Aisyah', 'admin@sarawakcrafts.my', '$2y$10$examplehashedpasswordforadminaccount0000000000000000000', '0128891122', 'No. 8, Lorong Kuching Heritage, 93000 Kuching', '93000', 'Kuching', 'Sarawak', 'admin', 1, '2026-12-08 03:12:23', '2026-12-08 03:12:23'),
(2, 'Siti Aminah binti Ali', 'aminah@example.com', '$2y$10$examplehashedpasswordformemberone00000000000000000000', '0128765432', 'Lot 12, Jalan Muara Tuang, 94300 Kota Samarahan', '94300', 'Kota Samarahan', 'Sarawak', 'member', 1, '2026-12-08 03:12:23', '2026-12-08 03:12:23'),
(3, 'Roderick Anak Nyawai', 'roderick.n@example.com', '$2y$10$examplehashedpasswordformembertwo00000000000000000000', '0198452210', 'Sublot 45, Jalan Brooke, 96000 Sibu', '96000', 'Sibu', 'Sarawak', 'member', 1, '2026-12-08 03:12:23', '2026-12-08 03:12:23');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_audit_logs`
--
ALTER TABLE `admin_audit_logs`
  ADD PRIMARY KEY (`audit_id`),
  ADD KEY `fk_audit_admin_user` (`admin_user_id`),
  ADD KEY `idx_audit_action_time` (`action_type`,`created_at`);

--
-- Indexes for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD PRIMARY KEY (`cart_item_id`),
  ADD UNIQUE KEY `uq_cart_session_product` (`session_token`,`product_id`),
  ADD KEY `fk_cart_user` (`user_id`),
  ADD KEY `fk_cart_product` (`product_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD KEY `idx_orders_user_status` (`user_id`,`status`),
  ADD KEY `idx_orders_created_at` (`created_at`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`order_item_id`),
  ADD KEY `fk_order_items_order` (`order_id`),
  ADD KEY `fk_order_items_product` (`product_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD UNIQUE KEY `transaction_ref` (`transaction_ref`),
  ADD KEY `fk_payments_order` (`order_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`product_id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `idx_products_category` (`category_id`),
  ADD KEY `idx_products_price` (`price`),
  ADD KEY `idx_products_availability` (`is_available`,`stock`);

--
-- Indexes for table `product_tags`
--
ALTER TABLE `product_tags`
  ADD PRIMARY KEY (`tag_id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `product_tag_map`
--
ALTER TABLE `product_tag_map`
  ADD PRIMARY KEY (`product_id`,`tag_id`),
  ADD KEY `fk_ptm_tag` (`tag_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_audit_logs`
--
ALTER TABLE `admin_audit_logs`
  MODIFY `audit_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `cart_items`
--
ALTER TABLE `cart_items`
  MODIFY `cart_item_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `order_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `order_item_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `payment_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `product_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `product_tags`
--
ALTER TABLE `product_tags`
  MODIFY `tag_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin_audit_logs`
--
ALTER TABLE `admin_audit_logs`
  ADD CONSTRAINT `fk_audit_admin_user` FOREIGN KEY (`admin_user_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

--
-- Constraints for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD CONSTRAINT `fk_cart_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON UPDATE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON UPDATE CASCADE;

--
-- Constraints for table `product_tag_map`
--
ALTER TABLE `product_tag_map`
  ADD CONSTRAINT `fk_ptm_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ptm_tag` FOREIGN KEY (`tag_id`) REFERENCES `product_tags` (`tag_id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
