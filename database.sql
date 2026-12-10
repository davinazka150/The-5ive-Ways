-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 10, 2026 at 06:09 AM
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
-- Database: `the5iveways_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `order_code` varchar(20) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `customer_name` varchar(100) NOT NULL,
  `customer_email` varchar(150) NOT NULL,
  `customer_phone` varchar(30) NOT NULL,
  `address` text NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `total` int(11) NOT NULL,
  `points_earned` int(11) DEFAULT 0,
  `status` varchar(50) DEFAULT 'menunggu',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `order_code`, `user_id`, `customer_name`, `customer_email`, `customer_phone`, `address`, `payment_method`, `total`, `points_earned`, `status`, `created_at`) VALUES
(1, '5W-TPIP0S', 1, 'davin', 'davin@mail.com', '123456789100', 'blablabla blablabla blablabla, jakarta 12345', 'Bank transfer', 1237000, 123, 'selesai', '2026-12-04 10:55:40'),
(2, '5W-TPIPGV', 3, 'rasidan', 'rasidont@mail.com', '123456789101', 'blablablabalblabla, Bekasi CIty 80090', 'E-wallet', 1276000, 127, 'selesai', '2026-12-04 11:05:19'),
(3, '5W-TPQDD5', 1, 'davin', 'davin@mail.com', '123456789100', 'blablabla blablabla blablabla, jakarta 12345', 'Bank transfer', 523000, 49, 'selesai', '2026-12-08 14:24:41'),
(4, '5W-TPQDGW', NULL, 'test guest checkout', 'guest@mail.com', '123456789100', 'alamattestcobacoba, kota coba 19283', 'Bank transfer', 1497000, 149, 'dikirim', '2026-12-08 14:26:56'),
(5, '5W-TPQF8G', 3, 'rasidan', 'rasidont@mail.com', '123456789101', 'blablablabalblabla, Bekasi CIty 80090', 'Bank transfer', 274000, 24, 'menunggu', '2026-12-08 15:05:04');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `size` varchar(10) NOT NULL,
  `qty` int(11) NOT NULL,
  `price` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `size`, `qty`, `price`) VALUES
(1, 1, 2, 'M', 1, 399000),
(2, 1, 1, 'M', 1, 249000),
(3, 1, 4, 'M', 1, 589000),
(4, 2, 1, 'M', 2, 249000),
(5, 2, 5, 'M', 1, 379000),
(6, 2, 2, 'M', 1, 399000),
(7, 3, 1, 'M', 2, 249000),
(8, 4, 4, 'M', 1, 589000),
(9, 4, 3, 'M', 1, 459000),
(10, 4, 6, 'M', 1, 449000),
(11, 5, 1, 'M', 1, 249000);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `way` enum('everyday','street','work','move','night') NOT NULL,
  `price` int(11) NOT NULL,
  `type` varchar(50) NOT NULL DEFAULT 'apparel',
  `image` varchar(255) DEFAULT '',
  `description` text DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'aktif',
  `stock_xs` int(11) NOT NULL DEFAULT 10,
  `stock_s` int(11) NOT NULL DEFAULT 10,
  `stock_m` int(11) NOT NULL DEFAULT 10,
  `stock_l` int(11) NOT NULL DEFAULT 10,
  `stock_xl` int(11) NOT NULL DEFAULT 10
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `way`, `price`, `type`, `image`, `description`, `status`, `stock_xs`, `stock_s`, `stock_m`, `stock_l`, `stock_xl`) VALUES
(1, 'Boxy Tee', 'everyday', 249000, 'tee', 'assets/img/boxy-tee.jpg', 'Heavyweight cotton tee with a relaxed boxy fit for daily wear.', 'aktif', 10, 10, 10, 10, 10),
(2, 'Relaxed Chino', 'everyday', 399000, 'pants', 'assets/img/relaxed-chino.jpg', 'Easy-moving cotton twill chinos built for everyday comfort.', 'aktif', 10, 10, 10, 10, 10),
(3, 'Wide Cargo', 'street', 459000, 'pants', 'assets/img/wide-cargo.jpg', 'Loose-cut utility cargo pants with deep side pockets.', 'aktif', 10, 10, 10, 10, 10),
(4, 'Polo V Neck Shirt', 'street', 589000, 'jacket', 'assets/img/nylon-coach-jacket.jpg', 'Water-resistant nylon coach jacket with snap buttons.', 'aktif', 10, 10, 10, 10, 10),
(5, 'Barrel Soft Pants', 'work', 379000, 'shirt', 'assets/img/barrel-soft-pants.png', 'Crisp button-down oxford shirt tailored for the office.', 'aktif', 10, 10, 10, 10, 10),
(6, 'Hoodie Soft', 'work', 449000, 'pants', 'assets/img/hoodie-soft.png', 'Sharp pleated trousers with a clean drape.', 'aktif', 10, 10, 10, 10, 10),
(7, 'Tennis Polo Shirt', 'move', 529000, 'jacket', 'assets/img/tennis-polo-shirt.png', 'Lightweight zip-up track jacket that keeps up with your pace.', 'aktif', 10, 10, 10, 10, 10),
(8, 'Tee Workout', 'move', 229000, 'shorts', 'assets/img/tee-workout.png', 'Breathable quick-dry shorts for training or lounging.', 'aktif', 10, 10, 10, 10, 10),
(9, 'Satin Overshirt', 'night', 499000, 'shirt', 'assets/img/satin-overshirt.png', 'Structured satin overshirt designed for after-dark layering.', 'aktif', 10, 10, 10, 10, 10),
(10, 'Crop Sweatshirt', 'night', 349000, 'skirt', 'assets/img/crop-sweatshirt.png', 'Bias-cut satin slip skirt with a subtle sheen.', 'aktif', 10, 10, 10, 10, 10),
(11, 'test', 'move', 200000, 'apparel', 'assets/img/products/prod_1796739082_869.png', 'test', 'aktif', 10, 10, 10, 10, 10);

-- --------------------------------------------------------

--
-- Table structure for table `subscribers`
--

CREATE TABLE `subscribers` (
  `id` int(11) NOT NULL,
  `email` varchar(150) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subscribers`
--

INSERT INTO `subscribers` (`id`, `email`, `created_at`) VALUES
(1, 'davin@email.com', '2026-12-05 10:55:29');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `phone` varchar(30) DEFAULT '',
  `birth` date DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(100) DEFAULT '',
  `zip` varchar(10) DEFAULT '',
  `photo` varchar(255) DEFAULT '',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `role` enum('admin','member') DEFAULT 'member'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `phone`, `birth`, `address`, `city`, `zip`, `photo`, `created_at`, `role`) VALUES
(1, 'davin', 'davin@mail.com', '$2y$10$HxaM7RoPxn9X1tqudf9RtOwy12I/J5TIl5fBdT/ND0TXMJfmTdT9y', '123456789100', '2007-02-04', 'blablabla blablabla blablabla', 'jakarta', '12345', '', '2026-12-04 05:23:19', 'member'),
(2, 'Admin 5ive Ways', 'admin@the5iveways.id', '$2y$10$LAa1UQb1JiJ2hxq0mrVfcOovloAWQC1Y.UijEBmbMCRkR2Zl34.aO', '', NULL, NULL, '', '', '', '2026-12-04 10:22:00', 'admin'),
(3, 'rasidan', 'rasidont@mail.com', '$2y$10$d7D2RX4xHN.npQM2jT3EluhDaw2U8KRRhg2paqY.WFMw.IJ7JUTPa', '123456789101', '2004-06-08', 'blablablabalblabla', 'Bekasi CIty', '80090', '', '2026-12-04 11:03:53', 'member');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_code` (`order_code`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `subscribers`
--
ALTER TABLE `subscribers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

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
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `subscribers`
--
ALTER TABLE `subscribers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
