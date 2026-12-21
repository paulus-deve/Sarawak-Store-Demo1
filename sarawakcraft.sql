-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 19, 2026 at 08:54 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sarawakcraft`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `action` varchar(100) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `order_id` int(11) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `admin_id`, `action`, `product_id`, `order_id`, `details`, `created_at`) VALUES
(1, 11, 'PRODUCT_CREATED', 32, NULL, 'Created product: Kuih Bom', '2026-12-18 16:08:45'),
(2, 11, 'VIEW_MEMBERS', NULL, NULL, 'Viewed members list', '2026-12-18 16:16:02'),
(3, 11, 'VIEW_MEMBERS', NULL, NULL, 'Viewed members list', '2026-12-18 16:16:50'),
(4, 12, 'LOGIN', NULL, NULL, 'Admin logged in', '2026-12-18 16:39:41'),
(5, 12, 'VIEW_MEMBERS', NULL, NULL, 'Viewed members list', '2026-12-18 16:39:43'),
(6, 12, 'PRICE_CHANGE', 30, NULL, 'Price: RM 26.00 → RM 30.00 (Sarawak Heritage Coaster Quartette)', '2026-12-18 16:41:55'),
(7, 12, 'LOGIN', NULL, NULL, 'Admin logged in', '2026-12-18 17:59:39'),
(8, 17, 'LOGIN', NULL, NULL, 'Admin logged in', '2026-12-19 06:31:45'),
(9, 17, 'VIEW_MEMBERS', NULL, NULL, 'Viewed members list', '2026-12-19 06:33:13'),
(10, 6, 'LOGIN', NULL, NULL, 'Admin logged in', '2026-12-19 06:33:43'),
(11, 6, 'LOGIN', NULL, NULL, 'Admin logged in', '2026-12-19 06:47:27'),
(12, 6, 'STOCK_CHANGE', 1, NULL, 'Stock: 0 → 4 (Sarawak Rattan Basket)', '2026-12-19 06:47:49'),
(13, 6, 'VIEW_MEMBERS', NULL, NULL, 'Viewed members list', '2026-12-19 07:00:22'),
(14, 12, 'LOGIN', NULL, NULL, 'Admin logged in', '2026-12-19 07:01:05'),
(15, 12, 'PRODUCT_DELETED', 6, NULL, 'Deleted product ID 6', '2026-12-19 07:03:56'),
(16, 12, 'PRODUCT_DELETED', 8, NULL, 'Deleted product ID 8', '2026-12-19 07:04:07'),
(17, 12, 'PRODUCT_DELETED', 16, NULL, 'Deleted product ID 16', '2026-12-19 07:09:09'),
(18, 12, 'LOGIN', NULL, NULL, 'Admin logged in', '2026-12-19 07:21:04'),
(19, 6, 'LOGIN', NULL, NULL, 'Admin logged in', '2026-12-19 07:21:38'),
(20, 12, 'LOGIN', NULL, NULL, 'Admin logged in', '2026-12-19 07:22:27'),
(21, 12, 'LOGIN', NULL, NULL, 'Admin logged in', '2026-12-19 07:29:18'),
(22, 12, 'VIEW_MEMBERS', NULL, NULL, 'Viewed members list', '2026-12-19 07:29:19'),
(23, 6, 'LOGIN', NULL, NULL, 'Admin logged in', '2026-12-19 07:32:25'),
(24, 6, 'VIEW_MEMBERS', NULL, NULL, 'Viewed members list', '2026-12-19 07:32:27'),
(25, 6, 'LOGIN', NULL, NULL, 'Admin logged in', '2026-12-19 07:36:10'),
(26, 6, 'VIEW_MEMBERS', NULL, NULL, 'Viewed members list', '2026-12-19 07:36:37'),
(27, 6, 'VIEW_MEMBERS', NULL, NULL, 'Viewed members list', '2026-12-19 07:36:42'),
(28, 6, 'VIEW_MEMBERS', NULL, NULL, 'Viewed members list', '2026-12-19 07:37:02'),
(29, 6, 'ORDER_STATUS_UPDATE', NULL, NULL, 'Order #28 → Completed', '2026-12-19 07:37:24'),
(30, 6, 'ORDER_STATUS_CHANGE', NULL, 28, 'Order #28 status: Completed → Pending', '2026-12-19 07:40:25'),
(31, 6, 'ORDER_STATUS_CHANGE', NULL, 28, 'Order #28 status: Pending → Processing', '2026-12-19 07:40:31');

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `qty` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cart`
--

INSERT INTO `cart` (`id`, `user_id`, `product_id`, `qty`) VALUES
(2, 5, 1, 1),
(29, 15, 29, 1);

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`, `created_at`) VALUES
(1, 'Pua Kumbu & Textiles', 'Traditional woven textiles', '2026-12-19 07:46:06'),
(2, 'Beadwork & Jewellery', 'Handcrafted bead accessories', '2026-12-19 07:46:06'),
(3, 'Woven Baskets & Rattan', 'Bamboo and rattan crafts', '2026-12-19 07:46:06'),
(4, 'Wood Carvings & Pottery', 'Carved wood and ceramic pieces', '2026-12-19 07:46:06'),
(5, 'Heritage Souvenirs & Keepsakes', 'Keepsake items', '2026-12-19 07:46:06'),
(6, 'Local Food', 'Sarawak local food products', '2026-12-19 07:46:06');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `status` varchar(20) DEFAULT 'pending',
  `created_at` datetime DEFAULT current_timestamp(),
  `name` varchar(100) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `postcode` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `total_amount`, `status`, `created_at`, `name`, `phone`, `address`, `city`, `postcode`) VALUES
(1, 3, 135.00, 'paid', '2026-12-07 23:50:08', NULL, NULL, NULL, NULL, NULL),
(2, 6, 90.00, 'paid', '2026-12-11 00:28:47', NULL, NULL, NULL, NULL, NULL),
(3, 6, 90.00, 'paid', '2026-12-11 00:29:48', NULL, NULL, NULL, NULL, NULL),
(4, 6, 120.00, 'paid', '2026-12-11 00:39:32', NULL, NULL, NULL, NULL, NULL),
(5, 6, 80.00, 'paid', '2026-12-11 20:47:35', NULL, NULL, NULL, NULL, NULL),
(28, 15, 15.50, 'Processing', '2026-12-19 15:35:27', 'Ronaldo', '0123456789', 'Taman Yen Yen', 'Kuching', '123456'),
(29, 15, 225.00, 'Paid', '2026-12-19 15:47:22', 'Ronaldo', '0123456789', 'Taman Yen Yen', 'Kuching', '123456');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `qty` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `name` varchar(150) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `qty`, `unit_price`, `name`) VALUES
(1, 1, 1, 3, 45.00, NULL),
(2, 2, 1, 2, 45.00, NULL),
(3, 3, 1, 2, 45.00, NULL),
(4, 4, 2, 1, 120.00, NULL),
(5, 5, 3, 1, 80.00, NULL),
(17, 28, 28, 1, 15.50, 'Sarawak Beaded Keychain Charm'),
(18, 29, 23, 1, 135.00, 'Traditional Sarawak Wooden Mask'),
(19, 29, 27, 5, 18.00, 'Pua Motif Woven Bookmark Set');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `method` varchar(50) NOT NULL DEFAULT 'cash',
  `payment_status` varchar(20) NOT NULL DEFAULT 'Pending',
  `reference` varchar(100) DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `order_id`, `amount`, `method`, `payment_status`, `reference`, `paid_at`, `created_at`) VALUES
(1, 1, 135.00, 'cash', 'Paid', NULL, '2026-12-07 23:50:08', '2026-12-19 07:46:06'),
(2, 2, 90.00, 'cash', 'Paid', NULL, '2026-12-11 00:28:47', '2026-12-19 07:46:06'),
(3, 3, 90.00, 'cash', 'Paid', NULL, '2026-12-11 00:29:48', '2026-12-19 07:46:06'),
(4, 4, 120.00, 'cash', 'Paid', NULL, '2026-12-11 00:39:32', '2026-12-19 07:46:06'),
(5, 5, 80.00, 'cash', 'Paid', NULL, '2026-12-11 20:47:35', '2026-12-19 07:46:06'),
(6, 28, 15.50, 'cash', 'Pending', NULL, NULL, '2026-12-19 07:46:06');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `image` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `category` varchar(100) NOT NULL DEFAULT 'Uncategorised',
  `category_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `price`, `stock`, `image`, `description`, `admin_id`, `category`, `category_id`) VALUES
(1, 'Sarawak Rattan Basket', 45.00, 4, 'prod_6b26260da44b96.10748053.jpg', '', 6, 'Pua Kumbu & Textiles', 1),
(2, 'Pua Kumbu Textile', 120.00, 3, 'prod_6b2626519a0c75.57993472.jpg', '', 6, 'Pua Kumbu & Textiles', 1),
(3, 'Borneo Wooden Mask', 80.00, 2, 'prod_6b2626808a8429.58364674.jpg', '', 6, 'Pua Kumbu & Textiles', 1),
(4, 'Beaded Necklace', 35.00, 18, 'prod_6b2626e7312c09.74918120.jpg', '', 6, 'Pua Kumbu & Textiles', 1),
(5, 'Bamboo Craft Vase', 60.00, 7, 'prod_6b262736db7a64.66297034.jpg', '', 6, 'Pua Kumbu & Textiles', 1),
(7, 'Kek Lapis Cheese Halal', 30.00, 10, 'prod_6b262c9dcc1672.56610025.jpg', 'Halal, Muslim products', 12, 'Local Food', 6),
(9, 'Pua Kumbu Table Runner', 189.90, 18, 'prod_6b2627b6697f46.71254959.jpg', 'Handwoven cotton table runner featuring traditional Sarawak geometric motifs in deep crimson and indigo tones.', 6, 'Pua Kumbu & Textiles', 1),
(10, 'Engkeramba Ceremonial Pua Kumbu Throw', 420.00, 7, 'prod_6b2627e75f8011.88406407.jpg', 'Detailed heritage textile piece woven with natural dye-inspired patterns suitable for wall display or throws.', 6, 'Pua Kumbu & Textiles', 1),
(11, 'Sarawak Motif Woven Cushion Cover', 58.00, 35, 'prod_6b262cdbf33918.53896677.jpg', 'Textured cushion cover crafted from traditional Sarawak woven fabric with concealed zipper closure.', 12, 'Pua Kumbu & Textiles', 1),
(12, 'Kain Tenunan Sarawak Scarf', 95.00, 22, 'prod_6b262d1f691a52.33307056.jpg', 'Lightweight handwoven shawl showcasing subtle ethnic borders for formal wear or travel keepsakes.', 12, 'Pua Kumbu & Textiles', 1),
(13, 'Orang Ulu Beaded Choker Necklace', 75.00, 25, 'prod_6b26282712d1b8.06339005.jpg', 'Hand-strung glass bead choker featuring classic Sarawak diamond and floral motifs with secure clasp.', 6, 'Beadwork & Jewellery', 2),
(14, 'Kenyah Multi-Strand Bead Bracelet', 34.50, 48, 'prod_6b2629116c2ea3.59093795.jpg', 'Colorful handcrafted bead bracelet made by local artisans using vibrant seed beads and traditional patterns.', 6, 'Beadwork & Jewellery', 2),
(15, 'Borneo Heritage Beaded Earrings', 28.00, 40, 'prod_6b262d5013fbc4.11397134.jpg', 'Lightweight dangle earrings crafted with intricate beadwork inspired by traditional Sarawak adornment.', 12, 'Beadwork & Jewellery', 2),
(17, 'Penan Handwoven Rattan Market Basket', 68.00, 30, 'prod_6b2629b526a797.33923051.jpg', 'Sturdy open-weave rattan basket ideal for market trips, picnics, or warm home storage solutions.', 6, 'Woven Baskets & Rattan', 3),
(18, 'Bemban Covered Storage Box Set', 112.00, 14, 'prod_6b262a0e929545.11163695.jpg', 'Set of two tightly woven bemban baskets with fitted lids for organizing crafts, linens, or accessories.', 6, 'Woven Baskets & Rattan', 3),
(19, 'Sarawak Rattan Serving Tray', 49.90, 27, 'prod_6b262deca8d4c9.48677329.jpg', 'Circular hand-plaited rattan tray with braided rim designed for serving tea, snacks, or table decor.', 12, 'Woven Baskets & Rattan', 3),
(20, 'Woven Pandan Picnic Mat', 54.00, 20, 'prod_6b262e9fefb658.48815223.jpg', 'Foldable mat woven from dried leaves with patterned trim, easy to roll up and carry anywhere.', 12, 'Woven Baskets & Rattan', 3),
(21, 'Miniature Woven Rattan Backpack', 84.00, 9, 'prod_6b262ed37dd635.46796698.jpg', 'Compact decorative and light-carry woven backpack blending traditional basketry with modern form.', 12, 'Woven Baskets & Rattan', 3),
(22, 'Hand-Carved Hornbill Wood Sculpture', 165.00, 11, 'prod_6b262a505fabf7.79490460.jpg', 'Detailed wooden carving of Sarawak iconic hornbill finished with smooth natural wood polish.', 6, 'Wood Carvings & Pottery', 4),
(23, 'Traditional Sarawak Wooden Mask', 135.00, 7, 'prod_6b262ac577e215.36711614.jpg', 'Hand-chiseled decorative wall mask featuring expressive carved relief and earthy natural tones.', 6, 'Wood Carvings & Pottery', 4),
(24, 'Sarawak Pottery Vases', 64.00, 24, 'prod_6b262f3387aac2.57119895.jpg', 'Wheel-thrown ceramic canister with snug lid and glaze finish suited for dry tea leaves or pantry goods.', 12, 'Wood Carvings & Pottery', 4),
(25, 'Terracotta Heritage Planter Pot', 42.00, 32, NULL, 'Hand-formed clay planter with subtle incised bands for indoor plants, succulents, or herbs.', 12, 'Wood Carvings & Pottery', 4),
(26, 'Carved Hardwood Desk Pen Holder', 38.00, 29, NULL, 'Solid wood desk organizer carved with traditional border motifs for stationery and daily essentials.', 12, 'Wood Carvings & Pottery', 4),
(27, 'Pua Motif Woven Bookmark Set', 18.00, 70, 'prod_6b262b210fb9c3.39961371.jpg', 'Pack of three woven fabric bookmarks with tassels featuring classic Sarawak textile patterns.', 6, 'Heritage Souvenirs & Keepsakes', 5),
(28, 'Sarawak Beaded Keychain Charm', 15.50, 89, 'prod_6b262b7f2d2c84.66400670.jpg', 'Small handcrafted beaded keyring make an easy travel souvenir for friends, family, or colleagues.', 6, 'Heritage Souvenirs & Keepsakes', 5),
(29, 'Mini Wooden Perisai Shield Magnet', 14.00, 63, NULL, 'Miniature carved shield fridge magnet inspired by traditional Sarawak warrior motifs.', 12, 'Heritage Souvenirs & Keepsakes', 5),
(30, 'Sarawak Heritage Coaster Quartette', 30.00, 49, NULL, 'Set of four cork-backed coasters decorated with cultural motifs from across Sarawak communities.', 12, 'Heritage Souvenirs & Keepsakes', 5);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('customer','admin') NOT NULL DEFAULT 'customer',
  `created_at` datetime DEFAULT current_timestamp(),
  `phone` varchar(30) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `postcode` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `created_at`, `phone`, `address`, `city`, `postcode`) VALUES
(6, 'Seller', 'seller@test.com', '$2y$10$hFYLX5K0eYqaiOTST3w.geT7cajM81V63k7d1Xq2EmUmtKmsi6mx6', 'admin', '2026-12-19 14:31:31', NULL, NULL, NULL, NULL),
(9, 'Cuba', 'cuba@gmail.com', '$2y$10$xFyXOjOAfEZvIx75aH/ptuSpgZvNCIkw38kqAc/aUwpdrgCQEku5m', 'customer', '2026-12-15 13:27:55', NULL, NULL, NULL, NULL),
(12, 'Jamal', 'jam@test.com', '$2y$10$THhMHWoA4M..SdB/JPTem.Sm6Ehb5zT3h9RUxHu5V..H1cyQbisTi', 'admin', '2026-12-17 23:04:05', NULL, NULL, NULL, NULL),
(15, 'Ronaldo', 'ronaldo@gmail.com', '$2y$10$8PqVXjIOQeIdHLJ2dCA1b.0Stxq5CHhD/49ZGfFKCgBwn8sOR.Ltm', 'customer', '2026-12-19 00:48:53', '0123456789', 'Taman Yen Yen', 'Kuching', '123456'),
(16, 'hahaah', 'haha@hah.com', '$2y$10$Qj1en6VA2zHc5JwzxahJt.Q1.I5pAnySxSVKitL4rAfFKPMbT4vz.', 'customer', '2026-12-19 01:06:07', NULL, NULL, NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_cart` (`user_id`,`product_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`);

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_order_fk` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_category_fk` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
