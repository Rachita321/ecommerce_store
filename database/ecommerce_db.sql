-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 10, 2026 at 04:48 PM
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
-- Database: `ecommerce_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password`, `created_at`) VALUES
(1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2026-07-07 09:37:09');

-- --------------------------------------------------------

--
-- Table structure for table `bill_settings`
--

CREATE TABLE `bill_settings` (
  `id` int(11) NOT NULL,
  `business_name` varchar(255) DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `website` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `vat_number` varchar(100) DEFAULT NULL,
  `invoice_prefix` varchar(20) DEFAULT NULL,
  `invoice_number` int(11) DEFAULT 1001,
  `currency` varchar(20) DEFAULT NULL,
  `currency_symbol` varchar(10) DEFAULT NULL,
  `tax_rate` decimal(5,2) DEFAULT NULL,
  `footer_message` text DEFAULT NULL,
  `show_logo` tinyint(1) DEFAULT 1,
  `show_tax` tinyint(1) DEFAULT 1,
  `show_discount` tinyint(1) NOT NULL DEFAULT 1,
  `show_customer_phone` tinyint(1) DEFAULT 1,
  `show_payment_status` tinyint(1) DEFAULT 1,
  `show_qr` tinyint(1) DEFAULT 1,
  `delivery_charge` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bill_settings`
--

INSERT INTO `bill_settings` (`id`, `business_name`, `logo`, `phone`, `email`, `website`, `address`, `vat_number`, `invoice_prefix`, `invoice_number`, `currency`, `currency_symbol`, `tax_rate`, `footer_message`, `show_logo`, `show_tax`, `show_discount`, `show_customer_phone`, `show_payment_status`, `show_qr`, `delivery_charge`) VALUES
(1, 'GlowCare', 'admin/uploads/logos/glowcare_logo_20260930_034123_9def03f0.png', '+977-98XXXXXXXX', 'info@glowcare.com', 'https://www.glowcare.com', 'Kathmandu, Nepal', '123456789', 'INV-', 1001, 'NPR', 'Rs.', 13.00, 'Thank you for shopping with GlowCare!', 1, 1, 1, 1, 1, 1, 200.00);

-- --------------------------------------------------------

--
-- Table structure for table `buy_later`
--

CREATE TABLE `buy_later` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `buy_later`
--

INSERT INTO `buy_later` (`id`, `user_id`, `product_id`, `created_at`) VALUES
(13, 12, 60, '2026-08-12 02:46:01'),
(15, 15, 60, '2026-08-13 13:33:41'),
(36, 5, 54, '2026-10-13 05:42:06'),
(37, 5, 52, '2026-10-13 05:42:08'),
(38, 5, 49, '2026-10-13 05:42:13'),
(44, 23, 60, '2026-10-13 09:43:09');

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `variant_id` int(11) DEFAULT NULL,
  `quantity` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cart`
--

INSERT INTO `cart` (`id`, `user_id`, `product_id`, `variant_id`, `quantity`) VALUES
(43, 13, 59, NULL, 1),
(47, 14, 42, NULL, 1),
(49, 15, 58, NULL, 2),
(51, 17, 58, NULL, 19),
(83, 23, 59, NULL, 1);

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` enum('Active','Hidden') DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`, `image`, `status`, `created_at`) VALUES
(1, 'Face Wash', '', '1785841485_facewash.jpg', 'Active', '2026-07-29 04:59:15'),
(2, 'Moisturizer', '', '1785841463_moisturizer.jpg', 'Active', '2026-07-29 04:59:15'),
(3, 'Serum', '', '1785841441_serum.jpg', 'Active', '2026-07-29 04:59:15'),
(4, 'Sunscreen', '', '1785841422_sunscreen.jpg', 'Active', '2026-07-29 04:59:15'),
(5, 'Hair Care', '', '1785841394_hair_serum.jpg', 'Active', '2026-07-29 04:59:15'),
(6, 'Perfume', '', '1785317960_feminine_perfume.jpg', 'Active', '2026-07-29 04:59:15'),
(7, 'Makeup', '', '1785841372_hero.jpg', 'Active', '2026-07-29 04:59:15'),
(15, 'blush', 'pink makeup blush', '1786585527_e54770bfb8f01107.jpg', 'Active', '2026-08-11 06:05:46');

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `subject` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_read` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contact_messages`
--

INSERT INTO `contact_messages`
(`id`, `full_name`, `email`, `phone`, `subject`, `message`, `created_at`, `is_read`)
VALUES
(1, 'Test Customer', 'test@example.com', '9800000000',
 'Product Inquiry', 'I would like more information about this product.',
 '2026-07-15 10:27:28', 0);
-- --------------------------------------------------------

--
-- Table structure for table `delivery_partners`
--

CREATE TABLE `delivery_partners` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `vehicle` varchar(50) DEFAULT NULL,
  `vehicle_no` varchar(30) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `status` enum('Available','Delivering','On Leave','Inactive') DEFAULT 'Available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `delivery_partners`
--

INSERT INTO `delivery_partners` (`id`, `name`, `phone`, `email`, `vehicle`, `vehicle_no`, `photo`, `status`, `created_at`) VALUES
(2, 'Ram Bahadur', '9801234567', 'ram@glowcare.com', 'Bike', 'Ba 12 Pa 3456', NULL, 'Available', '2026-07-30 12:27:04'),
(3, 'Sita Sharma', '9812345678', 'sita@glowcare.com', 'Scooter', 'Ba 15 Pa 9876', NULL, 'Available', '2026-07-30 12:27:04'),
(4, 'Hari Thapa', '9841112233', 'hari@glowcare.com', 'Van', 'Ba 3 Kha 2211', 'partner_1786549137.jpg', 'Delivering', '2026-07-30 12:27:04'),
(5, 'V', '+977-98XXXXXXXX', 'xxxxxx@gmail.com', 'Car', 'xxxxxxxx', 'partner_1786114294.jpg', 'Available', '2026-07-30 13:00:06');

-- --------------------------------------------------------

--
-- Table structure for table `inventory_history`
--

CREATE TABLE `inventory_history` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `type` enum('Stock In','Stock Out') NOT NULL,
  `note` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inventory_history`
--

INSERT INTO `inventory_history` (`id`, `product_id`, `quantity`, `type`, `note`, `created_at`) VALUES
(1, 59, 7, 'Stock In', 'aaaaaaaa', '2026-07-28 05:55:25'),
(2, 55, 6, 'Stock In', 'xxx', '2026-07-28 05:55:44'),
(3, 59, 3, 'Stock In', 'added items', '2026-07-28 07:15:41'),
(4, 58, 9, 'Stock In', 'return stock', '2026-07-31 12:11:26'),
(5, 45, 8, 'Stock In', 'xx', '2026-07-31 12:12:28'),
(6, 56, 9, 'Stock In', 'xx', '2026-07-31 12:12:48'),
(7, 54, 7, 'Stock In', 'xxx', '2026-08-05 02:17:46'),
(8, 58, 10, 'Stock In', 'return product', '2026-08-13 03:29:57'),
(9, 53, 10, 'Stock In', 'Customer high demand', '2026-08-14 00:50:24'),
(10, 60, 12, 'Stock In', 'abcd', '2026-08-20 03:12:27');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `status` enum('Unread','Read','Replied') NOT NULL DEFAULT 'Unread',
  `reply` text DEFAULT NULL,
  `replied_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `newsletter_subscribers`
--

CREATE TABLE `newsletter_subscribers` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `subscribed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `newsletter_subscribers`
--

INSERT INTO `newsletter_subscribers` (`id`, `email`, `subscribed_at`) VALUES
(4, 'blue@gmail.com', '2026-08-20 02:20:34'),
(5, 'test@example.com', '2026-10-13 06:10:16');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `recipient_type` enum('admin','staff','customer') NOT NULL,
  `recipient_id` int(11) DEFAULT NULL,
  `order_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `link` varchar(500) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `recipient_type`, `recipient_id`, `order_id`, `title`, `message`, `link`, `is_read`, `created_at`) VALUES
(2, 'staff', 1, 43, 'New Order Received', 'Order #GC-20260819-00043 has been placed by blue. Total: Rs. 1,700.00', 'track_order_admin.php?id=43', 0, '2026-08-19 13:30:01'),
(3, 'staff', 3, 43, 'New Order Received', 'Order #GC-20260819-00043 has been placed by blue. Total: Rs. 1,700.00', 'track_order_admin.php?id=43', 0, '2026-08-19 13:30:01'),
(5, 'staff', 1, 44, 'New Order Received', 'Order #GC-20260819-00044 has been placed by blue. Total: Rs. 1,400.00', 'track_order_admin.php?id=44', 0, '2026-08-19 13:33:47'),
(6, 'staff', 3, 44, 'New Order Received', 'Order #GC-20260819-00044 has been placed by blue. Total: Rs. 1,400.00', 'track_order_admin.php?id=44', 0, '2026-08-19 13:33:47'),
(16, 'staff', 1, 45, 'New Order Received', 'Order #GC-20260820-00045 has been placed by blue. Total: Rs. 3,400.40', 'track_order_admin.php?id=45', 0, '2026-08-20 01:50:53'),
(17, 'staff', 3, 45, 'New Order Received', 'Order #GC-20260820-00045 has been placed by blue. Total: Rs. 3,400.40', 'track_order_admin.php?id=45', 0, '2026-08-20 01:50:53'),
(18, 'staff', 5, 45, 'New Order Received', 'Order #GC-20260820-00045 has been placed by blue. Total: Rs. 3,400.40', 'track_order_admin.php?id=45', 0, '2026-08-20 01:50:53'),
(20, 'staff', 1, 46, 'New Order Received', 'Order #GC-20260820-00046 has been placed by blue. Total: Rs. 2,150.00', 'track_order_admin.php?id=46', 0, '2026-08-20 01:52:41'),
(21, 'staff', 3, 46, 'New Order Received', 'Order #GC-20260820-00046 has been placed by blue. Total: Rs. 2,150.00', 'track_order_admin.php?id=46', 0, '2026-08-20 01:52:41'),
(22, 'staff', 5, 46, 'New Order Received', 'Order #GC-20260820-00046 has been placed by blue. Total: Rs. 2,150.00', 'track_order_admin.php?id=46', 0, '2026-08-20 01:52:41'),
(25, 'staff', 1, 47, 'New Order Received', 'Order #GC-20260820-00047 has been placed by Rachita Deshar. Total: Rs. 950.00', 'track_order_admin.php?id=47', 0, '2026-08-20 03:09:32'),
(26, 'staff', 3, 47, 'New Order Received', 'Order #GC-20260820-00047 has been placed by Rachita Deshar. Total: Rs. 950.00', 'track_order_admin.php?id=47', 0, '2026-08-20 03:09:32'),
(27, 'staff', 5, 47, 'New Order Received', 'Order #GC-20260820-00047 has been placed by Rachita Deshar. Total: Rs. 950.00', 'track_order_admin.php?id=47', 0, '2026-08-20 03:09:32'),
(30, 'staff', 1, 48, 'New Order Received', 'Order #GC-20260820-00048 has been placed by Bunu Nagarkoti. Total: Rs. 500.00', 'track_order_admin.php?id=48', 0, '2026-08-20 03:34:24'),
(31, 'staff', 3, 48, 'New Order Received', 'Order #GC-20260820-00048 has been placed by Bunu Nagarkoti. Total: Rs. 500.00', 'track_order_admin.php?id=48', 0, '2026-08-20 03:34:24'),
(32, 'staff', 5, 48, 'New Order Received', 'Order #GC-20260820-00048 has been placed by Bunu Nagarkoti. Total: Rs. 500.00', 'track_order_admin.php?id=48', 0, '2026-08-20 03:34:24'),
(33, 'admin', NULL, 49, 'New Order Received', 'Order #GC-20260919-00049 has been placed by blue. Total: Rs. 1,600.00', 'track_order_admin.php?id=49', 0, '2026-09-19 10:06:21'),
(34, 'staff', 1, 49, 'New Order Received', 'Order #GC-20260919-00049 has been placed by blue. Total: Rs. 1,600.00', 'track_order_admin.php?id=49', 0, '2026-09-19 10:06:21'),
(35, 'staff', 3, 49, 'New Order Received', 'Order #GC-20260919-00049 has been placed by blue. Total: Rs. 1,600.00', 'track_order_admin.php?id=49', 0, '2026-09-19 10:06:21'),
(36, 'staff', 5, 49, 'New Order Received', 'Order #GC-20260919-00049 has been placed by blue. Total: Rs. 1,600.00', 'track_order_admin.php?id=49', 0, '2026-09-19 10:06:21'),
(37, 'admin', NULL, 50, 'New Order Received', 'Order #GC-20260920-00050 has been placed by blue. Total: Rs. 950.00', 'track_order_admin.php?id=50', 0, '2026-09-20 05:41:34'),
(38, 'staff', 1, 50, 'New Order Received', 'Order #GC-20260920-00050 has been placed by blue. Total: Rs. 950.00', 'track_order_admin.php?id=50', 0, '2026-09-20 05:41:34'),
(39, 'staff', 3, 50, 'New Order Received', 'Order #GC-20260920-00050 has been placed by blue. Total: Rs. 950.00', 'track_order_admin.php?id=50', 0, '2026-09-20 05:41:34'),
(40, 'staff', 5, 50, 'New Order Received', 'Order #GC-20260920-00050 has been placed by blue. Total: Rs. 950.00', 'track_order_admin.php?id=50', 0, '2026-09-20 05:41:34'),
(41, 'admin', NULL, 51, 'New Order Received', 'Order #GC-20260924-00051 has been placed by blue. Total: Rs. 200.00', 'track_order_admin.php?id=51', 0, '2026-09-24 10:17:42'),
(42, 'staff', 1, 51, 'New Order Received', 'Order #GC-20260924-00051 has been placed by blue. Total: Rs. 200.00', 'track_order_admin.php?id=51', 0, '2026-09-24 10:17:42'),
(43, 'staff', 3, 51, 'New Order Received', 'Order #GC-20260924-00051 has been placed by blue. Total: Rs. 200.00', 'track_order_admin.php?id=51', 0, '2026-09-24 10:17:42'),
(44, 'staff', 5, 51, 'New Order Received', 'Order #GC-20260924-00051 has been placed by blue. Total: Rs. 200.00', 'track_order_admin.php?id=51', 0, '2026-09-24 10:17:42'),
(45, 'admin', NULL, 52, 'New Order Received', 'Order #GC-20260924-00052 has been placed by blue. Total: Rs. 506.00', 'track_order_admin.php?id=52', 0, '2026-09-24 11:37:09'),
(46, 'staff', 1, 52, 'New Order Received', 'Order #GC-20260924-00052 has been placed by blue. Total: Rs. 506.00', 'track_order_admin.php?id=52', 0, '2026-09-24 11:37:09'),
(47, 'staff', 3, 52, 'New Order Received', 'Order #GC-20260924-00052 has been placed by blue. Total: Rs. 506.00', 'track_order_admin.php?id=52', 0, '2026-09-24 11:37:09'),
(48, 'staff', 5, 52, 'New Order Received', 'Order #GC-20260924-00052 has been placed by blue. Total: Rs. 506.00', 'track_order_admin.php?id=52', 0, '2026-09-24 11:37:09'),
(49, 'admin', NULL, 53, 'New Order Received', 'Order #GC-20260926-00053 has been placed by blue. Total: Rs. 550.00', 'track_order_admin.php?id=53', 0, '2026-09-26 13:44:21'),
(50, 'staff', 1, 53, 'New Order Received', 'Order #GC-20260926-00053 has been placed by blue. Total: Rs. 550.00', 'track_order_admin.php?id=53', 0, '2026-09-26 13:44:21'),
(51, 'staff', 3, 53, 'New Order Received', 'Order #GC-20260926-00053 has been placed by blue. Total: Rs. 550.00', 'track_order_admin.php?id=53', 0, '2026-09-26 13:44:21'),
(52, 'staff', 5, 53, 'New Order Received', 'Order #GC-20260926-00053 has been placed by blue. Total: Rs. 550.00', 'track_order_admin.php?id=53', 0, '2026-09-26 13:44:21'),
(53, 'admin', NULL, 54, 'New Order Received', 'Order #GC-20261013-00054 has been placed by blue. Total: Rs. 1,400.00', 'track_order_admin.php?id=54', 0, '2026-10-13 07:14:19'),
(54, 'staff', 1, 54, 'New Order Received', 'Order #GC-20261013-00054 has been placed by blue. Total: Rs. 1,400.00', 'track_order_admin.php?id=54', 0, '2026-10-13 07:14:19'),
(55, 'staff', 3, 54, 'New Order Received', 'Order #GC-20261013-00054 has been placed by blue. Total: Rs. 1,400.00', 'track_order_admin.php?id=54', 0, '2026-10-13 07:14:19'),
(56, 'staff', 5, 54, 'New Order Received', 'Order #GC-20261013-00054 has been placed by blue. Total: Rs. 1,400.00', 'track_order_admin.php?id=54', 0, '2026-10-13 07:14:19'),
(57, 'admin', NULL, 55, 'New Order Received', 'Order #GC-20261013-00055 has been placed by test test test test. Total: Rs. 2,050.00', 'track_order_admin.php?id=55', 0, '2026-10-13 08:15:22'),
(58, 'staff', 1, 55, 'New Order Received', 'Order #GC-20261013-00055 has been placed by test test test test. Total: Rs. 2,050.00', 'track_order_admin.php?id=55', 0, '2026-10-13 08:15:22'),
(59, 'staff', 3, 55, 'New Order Received', 'Order #GC-20261013-00055 has been placed by test test test test. Total: Rs. 2,050.00', 'track_order_admin.php?id=55', 0, '2026-10-13 08:15:22'),
(60, 'staff', 5, 55, 'New Order Received', 'Order #GC-20261013-00055 has been placed by test test test test. Total: Rs. 2,050.00', 'track_order_admin.php?id=55', 0, '2026-10-13 08:15:22'),
(61, 'admin', NULL, 56, 'New Order Received', 'Order #GC-20261020-07106 has been placed by blue. Total: Rs. 1,400.00', 'track_order_admin.php?id=56', 0, '2026-10-20 07:01:05'),
(62, 'staff', 1, 56, 'New Order Received', 'Order #GC-20261020-07106 has been placed by blue. Total: Rs. 1,400.00', 'track_order_admin.php?id=56', 0, '2026-10-20 07:01:05'),
(63, 'staff', 3, 56, 'New Order Received', 'Order #GC-20261020-07106 has been placed by blue. Total: Rs. 1,400.00', 'track_order_admin.php?id=56', 0, '2026-10-20 07:01:05'),
(64, 'staff', 5, 56, 'New Order Received', 'Order #GC-20261020-07106 has been placed by blue. Total: Rs. 1,400.00', 'track_order_admin.php?id=56', 0, '2026-10-20 07:01:05'),
(65, 'admin', NULL, 57, 'New Order Received', 'Order #GC-20261025-54312 has been placed by blue. Total: Rs. 1,400.00', 'track_order_admin.php?id=57', 0, '2026-10-25 04:34:14'),
(66, 'staff', 1, 57, 'New Order Received', 'Order #GC-20261025-54312 has been placed by blue. Total: Rs. 1,400.00', 'track_order_admin.php?id=57', 0, '2026-10-25 04:34:14'),
(67, 'staff', 3, 57, 'New Order Received', 'Order #GC-20261025-54312 has been placed by blue. Total: Rs. 1,400.00', 'track_order_admin.php?id=57', 0, '2026-10-25 04:34:14'),
(68, 'staff', 5, 57, 'New Order Received', 'Order #GC-20261025-54312 has been placed by blue. Total: Rs. 1,400.00', 'track_order_admin.php?id=57', 0, '2026-10-25 04:34:14'),
(69, 'admin', NULL, 63, 'New eSewa Order', 'A new order (#63) has been placed via eSewa and is awaiting payment.', 'order_details.php?id=63', 1, '2026-10-31 05:41:42'),
(70, 'admin', NULL, 63, 'New eSewa Order', 'A new order (#63) has been placed and paid via eSewa (NPR 650.00).', 'order_details.php?id=63', 0, '2026-10-31 05:42:05'),
(71, 'admin', NULL, 64, 'New eSewa Order', 'A new order (#64) has been placed via eSewa and is awaiting payment.', 'order_details.php?id=64', 0, '2026-11-22 03:13:56'),
(72, 'admin', NULL, 64, 'New eSewa Order', 'A new order (#64) has been placed and paid via eSewa (NPR 3,000.00).', 'order_details.php?id=64', 0, '2026-11-22 03:14:31'),
(73, 'admin', NULL, 65, 'New COD Order', 'A new Cash on Delivery order (#65) has been placed.', 'order_details.php?id=65', 0, '2026-11-22 03:35:11'),
(74, 'admin', NULL, 66, 'New Order (Cash on Delivery)', 'A new order (#66) has been placed.', 'order_details.php?id=66', 0, '2026-11-22 03:41:56'),
(75, 'admin', NULL, 67, 'New Order (Cash on Delivery)', 'A new order (#67) has been placed.', 'order_details.php?id=67', 0, '2026-11-22 03:47:05'),
(76, 'admin', NULL, 68, 'New Order (Cash on Delivery)', 'A new order (#68) has been placed.', 'order_details.php?id=68', 0, '2026-11-22 03:51:00'),
(77, 'admin', NULL, 69, 'New Order (Cash on Delivery)', 'A new order (#69) has been placed.', 'order_details.php?id=69', 0, '2026-11-22 04:08:49'),
(78, 'admin', NULL, 70, 'New Order (Cash on Delivery)', 'A new order (#70) has been placed.', 'order_details.php?id=70', 0, '2026-11-22 04:09:25'),
(79, 'admin', NULL, 71, 'New Order (Cash on Delivery)', 'A new order (#71) has been placed.', 'order_details.php?id=71', 0, '2026-11-22 04:32:28'),
(80, 'admin', NULL, 72, 'New Order (Cash on Delivery)', 'A new order (#72) has been placed.', 'order_details.php?id=72', 0, '2026-11-22 05:10:42'),
(81, 'admin', NULL, 73, 'New Order (Cash on Delivery)', 'A new order (#73) has been placed.', 'order_details.php?id=73', 0, '2026-11-22 05:11:39'),
(82, 'admin', NULL, 74, 'New Order (Cash on Delivery)', 'A new order (#74) has been placed.', 'order_details.php?id=74', 0, '2026-11-22 05:13:34'),
(83, 'admin', NULL, 75, 'New Order (Cash on Delivery)', 'A new order (#75) has been placed.', 'order_details.php?id=75', 0, '2026-11-22 05:14:08'),
(84, 'admin', NULL, 76, 'New Order (eSewa)', 'A new order (#76) has been placed.', 'order_details.php?id=76', 0, '2026-11-22 05:14:23'),
(85, 'admin', NULL, 76, 'New eSewa Order', 'A new order (#76) has been placed and paid via eSewa (NPR 506.00).', 'order_details.php?id=76', 0, '2026-11-22 05:14:43'),
(86, 'admin', NULL, 77, 'New COD Order', 'A new Cash on Delivery order (#77) has been placed.', 'order_details.php?id=77', 0, '2026-11-22 05:15:52'),
(87, 'admin', NULL, 78, 'New eSewa Order', 'A new order (#78) has been placed via eSewa and is awaiting payment.', 'order_details.php?id=78', 0, '2026-11-22 05:16:49'),
(88, 'admin', NULL, 78, 'New eSewa Order', 'A new order (#78) has been placed and paid via eSewa (NPR 506.00).', 'order_details.php?id=78', 0, '2026-11-22 05:17:09'),
(89, 'admin', NULL, 79, 'New COD Order', 'A new Cash on Delivery order (#79) has been placed.', 'order_details.php?id=79', 0, '2026-11-22 05:25:17'),
(90, 'admin', NULL, 88, 'New Order (Cash on Delivery)', 'A new order (#88) has been placed.', 'order_details.php?id=88', 0, '2026-11-22 06:39:52'),
(91, 'admin', NULL, 89, 'New Order (Cash on Delivery)', 'A new order (#89) has been placed.', 'order_details.php?id=89', 0, '2026-11-22 06:40:51'),
(92, 'admin', NULL, 90, 'New Order (Cash on Delivery)', 'A new order (#90) has been placed.', 'order_details.php?id=90', 0, '2026-11-22 06:49:49'),
(93, 'admin', NULL, 91, 'New Order (eSewa)', 'A new order (#91) has been placed.', 'order_details.php?id=91', 0, '2026-11-23 00:55:05'),
(94, 'admin', NULL, 91, 'New eSewa Order', 'A new order (#91) has been placed and paid via eSewa (NPR 950.00).', 'order_details.php?id=91', 0, '2026-11-23 00:55:42'),
(95, 'admin', NULL, 92, 'New Order (Cash on Delivery)', 'A new order (#92) has been placed.', 'order_details.php?id=92', 0, '2026-11-23 01:10:31'),
(96, 'admin', NULL, 93, 'New Order (eSewa)', 'A new order (#93) has been placed.', 'order_details.php?id=93', 0, '2026-11-23 01:11:02'),
(97, 'admin', NULL, 93, 'New eSewa Order', 'A new order (#93) has been placed and paid via eSewa (NPR 1,700.00).', 'order_details.php?id=93', 0, '2026-11-23 01:11:39'),
(98, 'admin', NULL, 94, 'New Order (eSewa)', 'A new order (#94) has been placed.', 'order_details.php?id=94', 0, '2026-11-23 02:02:18'),
(99, 'admin', NULL, 94, 'New eSewa Order', 'A new order (#94) has been placed and paid via eSewa (NPR 1,550.00).', 'order_details.php?id=94', 0, '2026-11-23 02:02:41'),
(100, 'admin', NULL, 95, 'New Order (Cash on Delivery)', 'A new order (#95) has been placed.', 'order_details.php?id=95', 0, '2026-11-23 05:42:01'),
(101, 'admin', NULL, 96, 'New Order (eSewa)', 'A new order (#96) has been placed.', 'order_details.php?id=96', 0, '2026-11-23 05:42:16');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `delivery_partner_id` int(11) DEFAULT NULL,
  `fullname` varchar(100) DEFAULT NULL,
  `total` decimal(10,2) DEFAULT NULL,
  `order_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `address` text DEFAULT NULL,
  `status` varchar(100) DEFAULT 'Order Placed',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `phone` varchar(20) DEFAULT NULL,
  `province` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `payment_status` varchar(20) DEFAULT 'Pending',
  `transaction_uuid` varchar(100) DEFAULT NULL,
  `tracking_number` varchar(50) DEFAULT NULL,
  `current_location` varchar(100) DEFAULT NULL,
  `estimated_delivery` date DEFAULT NULL,
  `order_number` varchar(30) DEFAULT NULL,
  `courier` varchar(50) DEFAULT NULL,
  `shipped_date` datetime DEFAULT NULL,
  `delivered_date` datetime DEFAULT NULL,
  `tracking_status` varchar(50) NOT NULL DEFAULT 'Order Placed',
  `stock_deducted` tinyint(1) NOT NULL DEFAULT 0,
  `delivery_partner` int(11) DEFAULT NULL,
  `delivery_charge` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `delivery_partner_id`, `fullname`, `total`, `order_date`, `address`, `status`, `created_at`, `phone`, `province`, `city`, `payment_method`, `payment_status`, `transaction_uuid`, `tracking_number`, `current_location`, `estimated_delivery`, `order_number`, `courier`, `shipped_date`, `delivered_date`, `tracking_status`, `stock_deducted`, `delivery_partner`, `delivery_charge`) VALUES
(8, 3, 4, 'Rachita Deshar', 799.00, '2026-07-11 13:04:10', 'LALITPUR', 'Order Placed', '2026-07-11 13:04:10', '9821342211', 'bagmati', 'lalitpur', 'Cash on Delivery', 'Pending', NULL, 'TRK202600008', 'GlowCare Warehouse', '2026-07-16', 'GC202600008', 'GlowCare Delivery', NULL, NULL, 'Order Placed', 0, 0, 0.00),
(9, 3, 2, 'Rachita Deshar', 1200.00, '2026-07-11 13:06:46', 'LALITPUR', 'Packed', '2026-07-11 13:06:46', '9821342211', 'bagmati', 'lalitpur', 'Cash on Delivery', 'Pending', NULL, 'TRK202600009', 'GlowCare Warehouse', '2026-07-16', 'GC202600009', 'GlowCare Delivery', NULL, NULL, 'Order Placed', 0, 0, 0.00),
(10, 3, 2, 'Rachita Deshar', 0.00, '2026-07-11 13:12:31', 'LALITPUR', 'Order Placed', '2026-07-11 13:12:31', '9821342211', 'bagmati', 'lalitpur', 'Cash on Delivery', 'Pending', NULL, 'TRK202600010', 'GlowCare Warehouse', '2026-07-16', 'GC202600010', 'GlowCare Delivery', NULL, NULL, 'Order Placed', 0, 0, 0.00),
(11, 3, 2, 'Rachita Deshar', 0.00, '2026-07-11 13:48:33', 'LALITPUR', 'Order Placed', '2026-07-11 13:48:33', '9821342211', 'bagmati', 'lalitpur', 'eSewa', 'Pending', NULL, 'TRK202600011', 'GlowCare Warehouse', '2026-07-16', 'GC202600011', 'GlowCare Delivery', NULL, NULL, 'Order Placed', 0, 0, 0.00),
(12, 3, 4, 'Rachita Deshar', 1200.00, '2026-07-12 09:31:52', 'LALITPUR', 'Order Placed', '2026-07-12 09:31:52', '9821342211', 'bagmati', 'lalitpur', 'Khalti', 'Pending', NULL, 'TRK396509C2E5', 'GlowCare Warehouse', '2026-07-17', 'GC-20260712-00012', 'GlowCare Delivery', NULL, NULL, 'Order Placed', 0, 0, 0.00),
(13, 3, NULL, 'Rachita Deshar', 1700.00, '2026-07-12 09:33:40', 'LALITPUR', 'Order Placed', '2026-07-12 09:33:40', '9821342211', 'bagmati', 'lalitpur', 'eSewa', 'Pending', NULL, 'TRKDD434F49C0', 'GlowCare Warehouse', '2026-07-17', 'GC-20260712-00013', 'GlowCare Delivery', NULL, NULL, 'Order Placed', 0, NULL, 0.00),
(14, 3, NULL, 'Rachita Deshar', 750.00, '2026-07-14 12:44:27', 'LALITPUR', 'Order Placed', '2026-07-14 12:44:27', '9821342211', 'bagmati', 'lalitpur', 'Khalti', 'Pending', NULL, 'TRKD64E46049F', 'GlowCare Warehouse', '2026-07-19', 'GC-20260714-00014', 'GlowCare Delivery', NULL, NULL, 'Order Placed', 0, NULL, 0.00),
(15, 3, NULL, 'Rachita Deshar', 750.00, '2026-07-14 12:45:14', 'LALITPUR', 'Order Placed', '2026-07-14 12:45:14', '9821342211', 'bagmati', 'lalitpur', 'Khalti', 'Pending', NULL, 'TRK7C604B3288', 'GlowCare Warehouse', '2026-07-19', 'GC-20260714-00015', 'GlowCare Delivery', NULL, NULL, 'Order Placed', 0, NULL, 0.00),
(16, 3, NULL, 'Rachita Deshar', 750.00, '2026-07-15 00:40:58', 'LALITPUR', 'Order Placed', '2026-07-15 00:40:58', '9821342211', 'bagmati', 'lalitpur', 'eSewa', 'Pending', NULL, 'TRK64B52FE1A8', 'GlowCare Warehouse', '2026-07-20', 'GC-20260715-00016', 'GlowCare Delivery', NULL, NULL, 'Order Placed', 0, NULL, 0.00),
(17, 3, NULL, 'qwert wert', 750.00, '2026-07-15 01:09:52', 'LALITPUR', 'Order Placed', '2026-07-15 01:09:52', '9821342211', 'bagmati', 'lalitpur', 'Cash on Delivery', 'Pending', NULL, 'TRK24008D367E', 'GlowCare Warehouse', '2026-07-20', 'GC-20260715-00017', 'GlowCare Delivery', NULL, NULL, 'Order Placed', 0, NULL, 0.00),
(18, 3, NULL, 'qwert wert', 750.00, '2026-07-15 01:13:15', 'LALITPUR', 'Order Placed', '2026-07-15 01:13:15', '9821342211', 'bagmati', 'lalitpur', 'Cash on Delivery', 'Pending', NULL, 'TRKA472AE6C11', 'GlowCare Warehouse', '2026-07-20', 'GC-20260715-00018', 'GlowCare Delivery', NULL, NULL, 'Shipped', 0, NULL, 0.00),
(19, 5, NULL, 'blue', 2400.00, '2026-07-19 12:01:49', 'LALITPUR', 'Order Placed', '2026-07-19 12:01:49', '+977-98XXXXXXXX', 'bagmati', 'lalitpur', 'Khalti', 'Pending', NULL, 'TRK4A7C0F665E', 'GlowCare Warehouse', '2026-07-24', 'GC-20260719-00019', 'GlowCare Delivery', NULL, NULL, 'Order Placed', 0, NULL, 0.00),
(21, 5, NULL, 'blue', 1200.00, '2026-07-19 12:03:40', 'LALITPUR', 'Order Placed', '2026-07-19 12:03:40', '+977-98XXXXXXXX', 'bagmati', 'lalitpur', 'eSewa', 'Paid', NULL, 'TRK11253EAB10', 'GlowCare Warehouse', '2026-07-24', 'GC-20260719-00021', 'GlowCare Delivery', '2026-07-30 12:50:38', '2026-07-30 14:44:15', 'Delivered', 0, NULL, 0.00),
(22, 5, NULL, 'blue', 2600.00, '2026-07-30 09:08:29', 'LALITPUR', 'Order Placed', '2026-07-30 09:08:29', '+977-98XXXXXXXX', 'bagmati', 'lalitpur', 'Khalti', 'Pending', NULL, 'TRK4CDA92C01F', 'GlowCare Warehouse', '2026-08-04', 'GC-20260730-00022', 'GlowCare Delivery', NULL, '2026-07-30 17:58:08', 'Out for Delivery', 0, 5, 0.00),
(23, 6, NULL, 'NANGSAL BOMJAN', 1050.00, '2026-08-03 04:51:38', 'LALITPUR', 'Order Placed', '2026-08-03 04:51:38', '9869040965', 'bagmati', 'lalitpur', 'eSewa', 'Pending', NULL, 'TRK6BE8863BBF', 'GlowCare Warehouse', '2026-08-08', 'GC-20260803-00023', 'GlowCare Delivery', NULL, NULL, 'Order Placed', 0, NULL, 0.00),
(24, 5, NULL, 'NANGSAL BOMJAN', 750.00, '2026-08-03 11:49:22', 'LALITPUR', 'Order Placed', '2026-08-03 11:49:22', '9869040965', 'bagmati', 'lalitpur', 'Cash on Delivery', 'Pending', NULL, 'TRK0A3EC12865', 'GlowCare Warehouse', '2026-08-08', 'GC-20260803-00024', 'GlowCare Delivery', NULL, NULL, 'Order Placed', 0, NULL, 0.00),
(25, 5, NULL, 'blue', 850.00, '2026-08-04 11:06:49', 'LALITPUR', 'Cancelled', '2026-08-04 11:06:49', '+977-98XXXXXXXX', 'bagmati', 'lalitpur', 'eSewa', 'Pending', NULL, 'TRK6622FD8E77', 'GlowCare Warehouse', '2026-08-09', 'GC-20260804-00025', 'GlowCare Delivery', NULL, NULL, 'Cancelled', 0, NULL, 0.00),
(26, 5, NULL, 'blue', 2199.00, '2026-08-04 11:55:33', 'LALITPUR', 'Order Placed', '2026-08-04 11:55:33', '+977-98XXXXXXXX', 'bagmati', 'lalitpur', 'eSewa', 'Paid', 'GC_6a71d335abbdf', 'TRK745FD87CE5', 'GlowCare Warehouse', '2026-08-09', 'GC-20260804-00026', 'GlowCare Delivery', NULL, '2026-08-04 18:30:45', 'Delivered', 0, 2, 0.00),
(27, 5, NULL, 'blue', 1200.00, '2026-08-04 12:34:08', 'LALITPUR', 'Order Placed', '2026-08-04 12:34:08', '+977-98XXXXXXXX', 'bagmati', 'lalitpur', 'Khalti', 'Paid', NULL, 'TRKA9CADEB314', 'GlowCare Warehouse', '2026-08-09', 'GC-20260804-00027', 'GlowCare Delivery', '2026-08-05 07:51:45', '2026-08-05 07:52:23', 'Delivered', 0, NULL, 0.00),
(28, 5, NULL, 'blue', 750.00, '2026-08-05 02:08:46', 'LALITPUR', 'Cancelled', '2026-08-05 02:08:46', '+977-98XXXXXXXX', 'bagmati', 'lalitpur', 'eSewa', 'Paid', 'GC_6a729b2ec7752', 'TRK4787D3B329', 'GlowCare Warehouse', '2026-08-10', 'GC-20260805-00028', 'GlowCare Delivery', NULL, NULL, 'Cancelled', 0, NULL, 0.00),
(29, 5, NULL, 'blue', 3600.00, '2026-08-05 02:12:08', 'LALITPUR', 'Order Placed', '2026-08-05 02:12:08', '+977-98XXXXXXXX', 'bagmati', 'lalitpur', 'eSewa', 'Paid', 'GC_6a729bf83089e', 'TRKCAA9871233', 'GlowCare Warehouse', '2026-08-10', 'GC-20260805-00029', 'GlowCare Delivery', NULL, NULL, 'Order Placed', 0, NULL, 0.00),
(30, 5, NULL, 'blue', 1800.00, '2026-08-08 05:20:49', 'LALITPUR', 'Order Placed', '2026-08-08 05:20:49', '+977-98XXXXXXXX', 'bagmati', 'lalitpur', 'Cash on Delivery', 'Pending', NULL, 'TRKF1C94A0190', 'GlowCare Warehouse', '2026-08-13', 'GC-20260808-00030', 'GlowCare Delivery', NULL, NULL, 'Order Placed', 0, NULL, 0.00),
(31, 5, NULL, 'blue', 1400.00, '2026-08-08 05:42:01', 'LALITPUR', 'Order Placed', '2026-08-08 05:42:01', '+977-98XXXXXXXX', 'bagmati', 'lalitpur', 'Cash on Delivery', 'Pending', NULL, 'TRK0E5F9DED53', 'GlowCare Warehouse', '2026-08-13', 'GC-20260808-00031', 'GlowCare Delivery', NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(32, 10, NULL, 'e x', 1250.00, '2026-08-09 05:00:03', 'kathmandu', 'Order Placed', '2026-08-09 05:00:03', '9800000000', 'Koshi Province', 'Kathmandu', 'eSewa', 'Paid', NULL, 'TRK4B36FD0841', 'GlowCare Warehouse', '2026-08-14', 'GC-20260809-00032', 'GlowCare Delivery', NULL, '2026-08-09 10:49:27', 'Delivered', 0, 2, 200.00),
(33, 5, NULL, 'blue', 500.00, '2026-08-09 05:01:01', 'LALITPUR', 'Cancelled', '2026-08-09 05:01:01', '+977-98XXXXXXXX', 'bagmati', 'lalitpur', 'eSewa', 'Paid', 'GC_6a78098de0ed3', 'TRK2C43190D56', 'GlowCare Warehouse', '2026-08-14', 'GC-20260809-00033', 'GlowCare Delivery', NULL, NULL, 'Cancelled', 0, NULL, 200.00),
(34, 11, NULL, 'blue', 1700.00, '2026-08-11 05:56:25', 'LALITPUR', 'Order Placed', '2026-08-11 05:56:25', '+977-98XXXXXXXX', 'bagmati', 'lalitpur', 'eSewa', 'Paid', 'GC_6a7ab98938a69', 'TRK4645889B22', 'GlowCare Warehouse', '2026-08-16', 'GC-20260811-00034', 'GlowCare Delivery', NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(35, 12, 4, 'e s', 950.00, '2026-08-12 02:54:38', 'LALITPUR', 'Out for Delivery', '2026-08-12 02:54:38', '+977-98XXXXXXXX', 'bagmati', 'lalitpur', 'eSewa', 'Pending', NULL, 'TRK4F7809F9CE', 'GlowCare Warehouse', '2026-08-17', 'GC-20260812-00035', 'GlowCare Delivery', '2026-08-23 12:34:02', NULL, 'Out for Delivery', 0, NULL, 200.00),
(36, 12, 4, 'e s', 950.00, '2026-08-12 02:55:56', 'LALITPUR', 'Order Placed', '2026-08-12 02:55:56', '+977-98XXXXXXXX', 'bagmati', 'lalitpur', 'eSewa', 'Paid', 'GC_6a7be0bc3034c', 'TRK374BAFA979', 'GlowCare Warehouse', '2026-08-17', 'GC-20260812-00036', 'GlowCare Delivery', NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(37, 5, 4, 'blue', 950.00, '2026-08-12 05:17:13', 'LALITPUR', 'Shipped', '2026-08-12 05:17:13', '+977-98XXXXXXXX', 'bagmati', 'lalitpur', 'eSewa', 'Paid', 'GC_6a7c01d9e640e', 'TRK8042AC424B', 'GlowCare Warehouse', '2026-08-17', 'GC-20260812-00037', 'GlowCare Delivery', '2026-08-19 06:44:39', '2026-08-12 21:21:49', 'Shipped', 0, NULL, 200.00),
(38, 5, 2, 'blue', 1400.00, '2026-08-13 01:29:49', 'LALITPUR', 'Order Placed', '2026-08-13 01:29:49', '+977-98XXXXXXXX', 'bagmati', 'lalitpur', 'eSewa', 'Pending', NULL, 'TRKA91B156E09', 'GlowCare Warehouse', '2026-08-18', 'GC-20260813-00038', 'GlowCare Delivery', NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(39, 14, 4, 'Niruta basnet', 2450.00, '2026-08-13 02:49:40', 'LALITPUR', 'Order Placed', '2026-08-13 02:49:40', '9808283616', 'Bagmati Province', 'lalitpur', 'eSewa', 'Paid', 'GC_6a7d30c430ef9', 'TRK39AE3B4E3D', 'GlowCare Warehouse', '2026-08-18', 'GC-20260813-00039', 'GlowCare Delivery', '2026-08-13 08:47:28', '2026-08-19 18:44:22', 'Delivered', 0, NULL, 200.00),
(40, 15, 2, 'C A', 950.00, '2026-08-13 12:51:03', 'LALITPUR', 'Processing', '2026-08-13 12:51:03', '9877777777', 'bagmati', 'lalitpur', 'Khalti', 'Paid', NULL, 'TRK556C6F025B', 'GlowCare Warehouse', '2026-08-18', 'GC-20260813-00040', 'GlowCare Delivery', '2026-08-13 18:39:07', NULL, 'Out for Delivery', 0, NULL, 200.00),
(41, 5, 2, 'blue', 1199.00, '2026-08-17 05:47:24', 'LALITPUR', 'Shipped', '2026-08-17 05:47:24', '9821342211', 'bagmati', 'lalitpur', 'eSewa', 'Paid', 'GC_6a82a06d10ef0', 'TRK1D342290AA', 'GlowCare Warehouse', NULL, 'GC-20260817-00041', 'GlowCare Delivery', '2026-09-20 08:08:39', '2026-08-18 14:51:38', 'Shipped', 0, 2, 200.00),
(42, 5, 4, 'blue', 1798.00, '2026-08-19 13:11:28', 'LALITPUR', 'Cancelled', '2026-08-19 13:11:28', '9821342211', 'Bagmati Province', 'lalitpur', 'Cash on Delivery', 'Pending', NULL, 'TRK67C35031B9', 'GlowCare Warehouse', '2026-08-24', 'GC-20260819-00042', 'GlowCare Delivery', NULL, NULL, 'Cancelled', 0, NULL, 200.00),
(43, 5, NULL, 'blue', 1700.00, '2026-08-19 13:30:01', 'LALITPUR', 'Order Placed', '2026-08-19 13:30:01', '9821342211', 'Bagmati Province', 'lalitpur', 'eSewa', 'Paid', 'GC_6a85afd9ab026', 'TRKF6E215745B', 'GlowCare Warehouse', '2026-08-24', 'GC-20260819-00043', 'GlowCare Delivery', '2026-08-20 07:43:22', NULL, 'Shipped', 0, NULL, 200.00),
(44, 5, 2, 'blue', 1400.00, '2026-08-19 13:33:47', 'LALITPUR', 'Order Placed', '2026-08-19 13:33:47', '9821342211', 'Bagmati Province', 'lalitpur', 'Cash on Delivery', 'Pending', NULL, 'TRKFB6F8032A9', 'GlowCare Warehouse', '2026-08-24', 'GC-20260819-00044', 'GlowCare Delivery', NULL, NULL, 'Processing', 0, NULL, 200.00),
(45, 5, 4, 'blue', 3400.40, '2026-08-20 01:50:53', 'Chapagaun', 'Order Placed', '2026-08-20 01:50:53', '9821342211', 'Bagmati Province', 'lalitpur', 'Cash on Delivery', 'Pending', NULL, 'TRK2C55A889DB', 'GlowCare Warehouse', '2026-08-25', 'GC-20260820-00045', 'GlowCare Delivery', NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(46, 5, 2, 'blue', 2150.00, '2026-08-20 01:52:41', 'LALITPUR', 'Delivered', '2026-08-20 01:52:41', '9821342211', 'Bagmati Province', 'lalitpur', 'eSewa', 'Paid', 'GC_6a865de92a28c', 'TRK473CB48E27', 'GlowCare Warehouse', NULL, 'GC-20260820-00046', 'GlowCare Delivery', '2026-09-24 09:39:27', '2026-09-24 10:54:14', 'Delivered', 0, 0, 200.00),
(47, 20, 4, 'Rachita Deshar', 950.00, '2026-08-20 03:09:32', 'LALITPUR', 'Shipped', '2026-08-20 03:09:32', '9821342211', 'Bagmati Province', 'lalitpur', 'eSewa', 'Paid', 'GC_6a866fec911b1', 'TRKB26B7D7140', 'GlowCare Warehouse', '2026-08-25', 'GC-20260820-00047', 'GlowCare Delivery', NULL, NULL, 'Shipped', 1, 0, 200.00),
(48, 21, 4, 'Bunu Nagarkoti', 500.00, '2026-08-20 03:34:24', 'LALITPUR', 'Order Placed', '2026-08-20 03:34:24', '9761517561', 'bagmati', 'lalitpur', 'eSewa', 'Paid', 'GC_6a8675c01b2c3', 'TRKB08DECB13B', 'GlowCare Warehouse', '2026-08-25', 'GC-20260820-00048', 'GlowCare Delivery', NULL, '2026-08-23 16:17:27', 'Delivered', 0, NULL, 200.00),
(49, 5, 4, 'blue', 1600.00, '2026-09-19 10:06:21', 'LALITPUR', 'Order Placed', '2026-09-19 10:06:21', '9821342211', 'Bagmati Province', 'lalitpur', 'eSewa', 'Paid', 'GC_6aae5e9d73eda', 'TRK30C0AA576E', 'GlowCare Warehouse', '2026-09-24', 'GC-20260919-00049', 'GlowCare Delivery', NULL, NULL, 'Out for Delivery', 0, NULL, 200.00),
(50, 5, 4, 'blue', 950.00, '2026-09-20 05:41:34', 'LALITPUR', 'Order Placed', '2026-09-20 05:41:34', '9821342211', 'Bagmati Province', 'lalitpur', 'Khalti', 'Pending', NULL, 'TRK67EC974CF5', 'GlowCare Warehouse', '2026-09-25', 'GC-20260920-00050', 'GlowCare Delivery', NULL, NULL, 'Processing', 0, NULL, 200.00),
(51, 5, NULL, 'blue', 200.00, '2026-09-24 10:17:42', 'LALITPUR', 'Cancelled', '2026-09-24 10:17:42', '9821342211', 'Bagmati', 'kathmundu', 'Cash on Delivery', 'Pending', NULL, 'TRKAF7365B672', 'GlowCare Warehouse', '2026-09-29', 'GC-20260924-00051', 'GlowCare Delivery', NULL, NULL, 'Cancelled', 0, NULL, 200.00),
(52, 5, NULL, 'blue', 506.00, '2026-09-24 11:37:09', 'LALITPUR', 'Order Placed', '2026-09-24 11:37:09', '9832113445', 'Bagmati', 'kathmundu', 'Cash on Delivery', 'Pending', NULL, 'TRK9E5888BEB2', 'GlowCare Warehouse', '2026-09-29', 'GC-20260924-00052', 'GlowCare Delivery', NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(53, 5, 2, 'blue', 550.00, '2026-09-26 13:44:21', 'LALITPUR', 'Order Placed', '2026-09-26 13:44:21', '9832113445', 'Bagmati', 'kathmundu', 'eSewa', 'Paid', 'GC_6ab7cc3537987', 'TRK5ABC5FB802', 'GlowCare Warehouse', '2026-10-01', 'GC-20260926-00053', 'GlowCare Delivery', NULL, NULL, 'Out for Delivery', 0, NULL, 200.00),
(54, 5, NULL, 'blue', 1400.00, '2026-10-13 07:14:19', 'LALITPUR', 'Order Placed', '2026-10-13 07:14:19', '9832113445', 'Bagmati', 'kathmundu', 'Cash on Delivery', 'Pending', NULL, 'TRK29DBCBE1AC', 'GlowCare Warehouse', '2026-10-18', 'GC-20261013-00054', 'GlowCare Delivery', NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(55, 23, NULL, 'test test test test', 2050.00, '2026-10-13 08:15:22', 'LALITPUR', 'Order Placed', '2026-10-13 08:15:22', '9877554321', 'Koshi Province', 'lalitpur', 'Cash on Delivery', 'Pending', NULL, 'TRK08885F280A', 'GlowCare Warehouse', '2026-10-18', 'GC-20261013-00055', 'GlowCare Delivery', NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(56, 5, 4, 'blue', 1400.00, '2026-10-20 07:01:05', 'LALITPUR', 'Out for Delivery', '2026-10-20 07:01:05', '9832113445', 'Bagmati', 'kathmundu', 'Cash on Delivery', 'Pending', NULL, 'TRKE7BDA0AD38', 'GlowCare Warehouse', '2026-10-25', 'GC-20261020-07106', 'GlowCare Delivery', NULL, NULL, 'Out for Delivery', 1, 0, 200.00),
(57, 5, NULL, 'blue', 1400.00, '2026-10-25 04:34:14', 'LALITPUR', 'Order Placed', '2026-10-25 04:34:14', '9832113445', 'Bagmati', 'kathmundu', 'eSewa', 'Paid', NULL, 'TRKDE293141D9', 'GlowCare Warehouse', '2026-10-30', 'GC-20261025-54312', 'GlowCare Delivery', NULL, NULL, 'Order Placed', 1, NULL, 200.00),
(58, 5, NULL, 'blue', 506.00, '2026-10-31 05:13:56', 'LALITPUR', 'Order Placed', '2026-10-31 05:13:56', '9832113445', 'Bagmati', 'kathmundu', 'eSewa', 'Paid', 'ORD-58-1793423636', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(59, 5, NULL, 'blue', 506.00, '2026-10-31 05:16:43', 'LALITPUR', 'Order Placed', '2026-10-31 05:16:43', '9832113445', 'Bagmati', 'kathmundu', 'eSewa', 'Pending', 'ORD-59-1793423803', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(60, 5, NULL, 'blue', 1050.00, '2026-10-31 05:20:25', 'LALITPUR', 'Order Placed', '2026-10-31 05:20:25', '9832113445', 'Bagmati', 'kathmundu', 'eSewa', 'Pending', 'ORD-60-1793424025', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(61, 5, NULL, 'blue', 1050.00, '2026-10-31 05:24:50', 'LALITPUR', 'Order Placed', '2026-10-31 05:24:50', '9832113445', 'Bagmati', 'kathmundu', 'eSewa', 'Pending', 'ORD-61-1793424290', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(62, 5, NULL, 'blue', 1050.00, '2026-10-31 05:29:11', 'LALITPUR', 'Order Placed', '2026-10-31 05:29:11', '9832113445', 'Bagmati', 'kathmundu', 'eSewa', 'Paid', 'ORD-62-1793424551', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(63, 5, 2, 'blue', 650.00, '2026-10-31 05:41:42', 'LALITPUR', 'Confirmed', '2026-10-31 05:41:42', '9832113445', 'Bagmati', 'kathmundu', 'eSewa', 'Paid', 'ORD-63-6ae57f96e1966', '', 'GlowCare Warehouse', NULL, NULL, 'GlowCare Delivery', '2026-11-21 11:27:17', NULL, 'Shipped', 0, NULL, 200.00),
(64, 24, 4, 'Sophia A', 3000.00, '2026-11-22 03:13:56', 'Kathmandu', 'Confirmed', '2026-11-22 03:13:56', '9855003321', 'Bagmati Province', 'kathmundu', 'eSewa', 'Paid', 'ORD-64-6b025df47e5b1', 'TRK11253EAB11', 'GlowCare Warehouse', '2026-11-22', NULL, 'GlowCare Delivery', NULL, '2026-11-22 09:02:02', 'Delivered', 0, NULL, 200.00),
(65, 24, NULL, 'Sophia A', 950.00, '2026-11-22 03:35:11', 'Kathmandu', 'Cancelled', '2026-11-22 03:35:11', '9855003321', 'Bagmati Province', 'kathmundu', 'Cash on Delivery', 'Pending', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Cancelled', 0, NULL, 200.00),
(66, NULL, NULL, 'Sophia A', 506.00, '2026-11-22 03:41:56', 'Kathmandu', 'Order Placed', '2026-11-22 03:41:56', '9855003321', 'Bagmati Province', 'kathmundu', 'Cash on Delivery', 'unpaid', NULL, NULL, NULL, NULL, 'ORD-6B026484125EE', NULL, NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(67, NULL, NULL, 'Sophia A', 506.00, '2026-11-22 03:47:05', 'Kathmandu', 'Order Placed', '2026-11-22 03:47:05', '9855003321', 'Bagmati Province', 'kathmundu', 'Cash on Delivery', 'unpaid', NULL, NULL, NULL, NULL, 'ORD-6B0265B914993', NULL, NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(68, NULL, NULL, 'Sophia A', 506.00, '2026-11-22 03:51:00', 'Kathmandu', 'Order Placed', '2026-11-22 03:51:00', '9855003321', 'Bagmati Province', 'kathmundu', 'Cash on Delivery', 'unpaid', NULL, NULL, NULL, NULL, 'ORD-6B0266A4A08B4', NULL, NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(69, NULL, NULL, 'Sophia A', 506.00, '2026-11-22 04:08:49', 'Kathmandu', 'Order Placed', '2026-11-22 04:08:49', '9855003321', 'Bagmati Province', 'kathmundu', 'Cash on Delivery', 'unpaid', NULL, NULL, NULL, NULL, 'ORD-6B026AD16B8B3', NULL, NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(70, NULL, NULL, 'Sophia A', 506.00, '2026-11-22 04:09:25', 'Kathmandu', 'Order Placed', '2026-11-22 04:09:25', '9855003321', 'Bagmati Province', 'kathmundu', 'Cash on Delivery', 'unpaid', NULL, NULL, NULL, NULL, 'ORD-6B026AF578E96', NULL, NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(71, NULL, NULL, 'Sophia A', 506.00, '2026-11-22 04:32:28', 'Kathmandu', 'Order Placed', '2026-11-22 04:32:28', '9855003321', 'Bagmati Province', 'kathmundu', 'Cash on Delivery', 'unpaid', NULL, NULL, NULL, NULL, 'ORD-6B02705C312DB', NULL, NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(72, NULL, NULL, 'Sophia A', 812.00, '2026-11-22 05:10:42', 'Kathmandu', 'Order Placed', '2026-11-22 05:10:42', '9855003321', 'Bagmati Province', 'kathmundu', 'Cash on Delivery', 'unpaid', NULL, NULL, NULL, NULL, 'ORD-6B027952D69C3', NULL, NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(73, NULL, NULL, 'Sophia A', 506.00, '2026-11-22 05:11:39', 'Kathmandu', 'Order Placed', '2026-11-22 05:11:39', '9855003321', 'Bagmati Province', 'kathmundu', 'Cash on Delivery', 'unpaid', NULL, NULL, NULL, NULL, 'ORD-6B02798B38452', NULL, NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(74, NULL, NULL, 'Sophia A', 506.00, '2026-11-22 05:13:34', 'Kathmandu', 'Order Placed', '2026-11-22 05:13:34', '9855003321', 'Bagmati Province', 'kathmundu', 'Cash on Delivery', 'unpaid', NULL, NULL, NULL, NULL, 'ORD-6B0279FE9FBAA', NULL, NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(75, NULL, NULL, 'Sophia A', 506.00, '2026-11-22 05:14:08', 'Kathmandu', 'Order Placed', '2026-11-22 05:14:08', '9855003321', 'Bagmati Province', 'kathmundu', 'Cash on Delivery', 'unpaid', NULL, NULL, NULL, NULL, 'ORD-6B027A202F01F', NULL, NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(76, NULL, NULL, 'Sophia A', 506.00, '2026-11-22 05:14:23', 'Kathmandu', 'Confirmed', '2026-11-22 05:14:23', '9855003321', 'Bagmati Province', 'kathmundu', 'eSewa', 'Paid', 'ORD-76-6b027a2ff14ac', NULL, NULL, NULL, 'ORD-6B027A2FEF977', NULL, NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(77, 24, NULL, 'Sophia A', 506.00, '2026-11-22 05:15:52', 'Kathmandu', 'Confirmed', '2026-11-22 05:15:52', '9855003321', 'Bagmati Province', 'kathmundu', 'Cash on Delivery', 'Pending', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(78, 24, NULL, 'Sophia A', 506.00, '2026-11-22 05:16:49', 'Kathmandu', 'Confirmed', '2026-11-22 05:16:49', '9855003321', 'Bagmati Province', 'kathmundu', 'eSewa', 'Paid', 'ORD-78-6b027ac1354c9', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(79, 24, NULL, 'Sophia A', 506.00, '2026-11-22 05:25:17', 'Kathmandu', 'Confirmed', '2026-11-22 05:25:17', '9855003321', 'Bagmati Province', 'kathmundu', 'Cash on Delivery', 'Pending', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(88, 24, NULL, 'Sophia A', 600.07, '2026-11-22 06:39:52', 'Kathmandu', 'Order Placed', '2026-11-22 06:39:52', '9855003321', 'Bagmati Province', 'kathmundu', 'Cash on Delivery', 'unpaid', NULL, NULL, NULL, NULL, 'ORD-6B028E384BF3B', NULL, NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(89, 24, NULL, 'Sophia A', 515.00, '2026-11-22 06:40:51', 'Kathmandu', 'Order Placed', '2026-11-22 06:40:51', '9855003321', 'Bagmati Province', 'kathmundu', 'Cash on Delivery', 'unpaid', NULL, NULL, NULL, NULL, 'ORD-6B028E73DDA89', NULL, NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(90, 24, NULL, 'Sophia A', 506.00, '2026-11-22 06:49:49', 'Kathmandu', 'Order Placed', '2026-11-22 06:49:49', '9855003321', 'Bagmati Province', 'kathmundu', 'Cash on Delivery', 'unpaid', NULL, NULL, NULL, NULL, 'ORD-6B02908D8BDEE', NULL, NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(91, 24, 4, 'Sophia A', 950.00, '2026-11-23 00:55:05', 'Kathmandu', 'Confirmed', '2026-11-23 00:55:05', '9855003321', 'Bagmati', 'kathmundu', 'eSewa', 'Paid', 'ORD-91-6b038ee980386', 'TRK11253EAB11', 'GlowCare Warehouse', '2026-11-22', 'ORD-6B038EE979968', 'GlowCare Delivery', '2026-11-23 06:48:48', NULL, 'Shipped', 0, NULL, 200.00),
(92, 24, NULL, 'Sophia A', 2900.00, '2026-11-23 01:10:31', 'Kathmandu', 'Order Placed', '2026-11-23 01:10:31', '9855003321', 'Bagmati', 'kathmundu', 'Cash on Delivery', 'unpaid', NULL, NULL, NULL, NULL, 'ORD-6B0392877D7DE', NULL, NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(93, 24, NULL, 'Sophia A', 1700.00, '2026-11-23 01:11:02', 'Kathmandu', 'Confirmed', '2026-11-23 01:11:02', '9855003321', 'Bagmati', 'kathmundu', 'eSewa', 'Paid', 'ORD-93-6b0392a6b4d22', NULL, NULL, NULL, 'ORD-6B0392A6B3163', NULL, NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(94, 24, NULL, 'Sophia A', 1550.00, '2026-11-23 02:02:18', 'Kathmandu', 'Confirmed', '2026-11-23 02:02:18', '9855003321', 'Bagmati', 'kathmundu', 'eSewa', 'Paid', 'ORD-94-6b039eaaac309', NULL, NULL, NULL, 'ORD-6B039EAAA91EB', NULL, NULL, NULL, 'Order Placed', 0, NULL, 200.00),
(95, 5, NULL, 'blue', 5400.00, '2026-11-23 05:42:01', 'LALITPUR', 'Order Placed', '2026-11-23 05:42:01', '9832113445', 'Bagmati', 'kathmundu', 'Cash on Delivery', 'unpaid', NULL, NULL, NULL, NULL, 'ORD-6B03D2293CAE4', NULL, NULL, NULL, 'Order Placed', 0, NULL, 0.00),
(96, 5, NULL, 'blue', 875.00, '2026-11-23 05:42:16', 'LALITPUR', 'Order Placed', '2026-11-23 05:42:16', '9832113445', 'Bagmati', 'kathmundu', 'eSewa', 'pending', 'ORD-96-6b03d2383b5df', NULL, NULL, NULL, 'ORD-6B03D23839E80', NULL, NULL, NULL, 'Order Placed', 0, NULL, 200.00);

-- --------------------------------------------------------

--
-- Table structure for table `order_cancellations`
--

CREATE TABLE `order_cancellations` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `reason` text NOT NULL,
  `status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `refund_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `refund_status` varchar(30) NOT NULL DEFAULT 'Not Required',
  `refunded_at` datetime DEFAULT NULL,
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_cancellations`
--

INSERT INTO `order_cancellations` (`id`, `order_id`, `customer_name`, `email`, `reason`, `status`, `refund_amount`, `refund_status`, `refunded_at`, `requested_at`) VALUES
(1, 28, '', '', 'i change my mind', 'Approved', 0.00, 'Not Required', NULL, '2026-08-09 06:17:56'),
(2, 25, '', '', 'i ordered by mistake', 'Approved', 0.00, 'Not Required', NULL, '2026-08-09 10:16:06'),
(3, 33, '', '', 'wrong product', 'Approved', 500.00, 'Pending', NULL, '2026-08-09 10:57:15'),
(4, 42, '', '', 'change my mind', 'Approved', 0.00, 'Not Required', NULL, '2026-08-20 02:02:32'),
(5, 47, '', '', 'change my mind', 'Approved', 950.00, 'Processing', NULL, '2026-08-20 03:10:57'),
(6, 51, '', '', 'it is mistake', 'Approved', 0.00, 'Not Required', NULL, '2026-09-24 11:20:12'),
(7, 65, '', '', 'found a better product', 'Approved', 0.00, 'Not Required', NULL, '2026-11-22 03:39:50');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `variant_id` int(11) DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `original_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(5,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `variant_id`, `quantity`, `price`, `original_price`, `discount`) VALUES
(8, 8, 40, NULL, 1, 799.00, 0.00, 0.00),
(9, 9, 58, NULL, 1, 1200.00, 0.00, 0.00),
(10, 12, 58, NULL, 1, 1200.00, 0.00, 0.00),
(11, 13, 55, NULL, 1, 1700.00, 0.00, 0.00),
(12, 14, 59, NULL, 1, 750.00, 0.00, 0.00),
(13, 15, 59, NULL, 1, 750.00, 0.00, 0.00),
(14, 16, 59, NULL, 1, 750.00, 0.00, 0.00),
(15, 17, 59, NULL, 1, 750.00, 0.00, 0.00),
(16, 18, 59, NULL, 1, 750.00, 0.00, 0.00),
(17, 19, 58, NULL, 2, 1200.00, 0.00, 0.00),
(18, 21, 58, NULL, 1, 1200.00, 0.00, 0.00),
(19, 22, 59, NULL, 3, 750.00, 0.00, 0.00),
(20, 22, 44, NULL, 1, 350.00, 0.00, 0.00),
(21, 23, 59, NULL, 1, 750.00, 0.00, 0.00),
(22, 23, 56, NULL, 1, 300.00, 0.00, 0.00),
(23, 24, 59, NULL, 1, 750.00, 0.00, 0.00),
(24, 25, 45, NULL, 1, 850.00, 0.00, 0.00),
(25, 26, 58, NULL, 1, 1200.00, 0.00, 0.00),
(26, 26, 41, NULL, 1, 999.00, 0.00, 0.00),
(27, 27, 58, NULL, 1, 1200.00, 0.00, 0.00),
(28, 28, 59, NULL, 1, 750.00, 0.00, 0.00),
(29, 29, 58, NULL, 1, 1200.00, 0.00, 0.00),
(30, 29, 56, NULL, 8, 300.00, 0.00, 0.00),
(31, 30, 54, NULL, 1, 1800.00, 0.00, 0.00),
(32, 31, 58, NULL, 1, 1200.00, 0.00, 0.00),
(33, 32, 56, NULL, 1, 300.00, 0.00, 0.00),
(34, 32, 59, NULL, 1, 750.00, 0.00, 0.00),
(35, 33, 56, NULL, 1, 300.00, 0.00, 0.00),
(36, 34, 59, NULL, 2, 750.00, 0.00, 0.00),
(37, 35, 60, NULL, 1, 750.00, 0.00, 0.00),
(38, 36, 60, NULL, 1, 750.00, 0.00, 0.00),
(39, 37, 60, NULL, 1, 750.00, 0.00, 0.00),
(40, 38, 58, NULL, 1, 1200.00, 0.00, 0.00),
(41, 39, 59, NULL, 1, 750.00, 0.00, 0.00),
(42, 39, 60, NULL, 2, 750.00, 0.00, 0.00),
(43, 40, 60, NULL, 1, 750.00, 0.00, 0.00),
(44, 41, 41, NULL, 1, 999.00, 0.00, 0.00),
(45, 42, 40, NULL, 2, 799.00, 0.00, 0.00),
(46, 43, 53, NULL, 1, 1500.00, 0.00, 0.00),
(47, 44, 58, NULL, 1, 1200.00, 0.00, 0.00),
(48, 45, 60, NULL, 4, 800.10, 0.00, 0.00),
(49, 46, 59, NULL, 1, 750.00, 0.00, 0.00),
(50, 46, 58, NULL, 1, 1200.00, 0.00, 0.00),
(51, 47, 59, NULL, 1, 750.00, 0.00, 0.00),
(52, 48, 56, NULL, 1, 300.00, 0.00, 0.00),
(53, 49, 49, NULL, 1, 1400.00, 0.00, 0.00),
(54, 50, 59, NULL, 1, 750.00, 0.00, 0.00),
(55, 51, 60, NULL, 1, 0.00, 0.00, 0.00),
(56, 52, 60, NULL, 1, 306.00, 0.00, 0.00),
(57, 53, 44, NULL, 1, 350.00, 0.00, 0.00),
(58, 54, 58, NULL, 1, 1200.00, 0.00, 0.00),
(59, 55, 58, NULL, 1, 1200.00, 0.00, 0.00),
(60, 55, 43, NULL, 1, 650.00, 0.00, 0.00),
(61, 56, 58, NULL, 1, 1200.00, 1200.00, 0.00),
(62, 57, 59, NULL, 1, 750.00, 750.00, 0.00),
(63, 57, 50, NULL, 1, 450.00, 450.00, 0.00),
(64, 58, 60, NULL, 1, 306.00, 340.00, 10.00),
(65, 59, 60, NULL, 1, 306.00, 340.00, 10.00),
(66, 60, 52, NULL, 1, 850.00, 850.00, 0.00),
(67, 61, 52, NULL, 1, 850.00, 850.00, 0.00),
(68, 62, 52, NULL, 1, 850.00, 850.00, 0.00),
(69, 63, 50, NULL, 1, 450.00, 450.00, 0.00),
(70, 64, 49, NULL, 2, 1400.00, 1400.00, 0.00),
(71, 65, 59, NULL, 1, 750.00, 750.00, 0.00),
(72, 66, 60, NULL, 1, 306.00, 340.00, 10.00),
(73, 67, 60, NULL, 1, 306.00, 340.00, 10.00),
(74, 68, 60, NULL, 1, 306.00, 340.00, 10.00),
(75, 69, 60, NULL, 1, 306.00, 340.00, 10.00),
(76, 70, 60, NULL, 1, 306.00, 340.00, 10.00),
(77, 71, 60, NULL, 1, 306.00, 340.00, 10.00),
(78, 72, 60, NULL, 2, 306.00, 340.00, 10.00),
(79, 73, 60, NULL, 1, 306.00, 340.00, 10.00),
(80, 74, 60, NULL, 1, 306.00, 340.00, 10.00),
(81, 75, 60, NULL, 1, 306.00, 340.00, 10.00),
(82, 76, 60, NULL, 1, 306.00, 340.00, 10.00),
(83, 77, 60, NULL, 1, 306.00, 340.00, 10.00),
(84, 78, 60, NULL, 1, 306.00, 340.00, 10.00),
(85, 79, 60, NULL, 1, 306.00, 340.00, 10.00),
(94, 88, 60, 5, 1, 400.07, 500.09, 20.00),
(95, 89, 60, 6, 1, 315.00, 350.00, 10.00),
(96, 90, 60, NULL, 1, 306.00, 340.00, 10.00),
(97, 91, 59, NULL, 1, 750.00, 750.00, 0.00),
(98, 92, 59, NULL, 4, 675.00, 750.00, 10.00),
(99, 93, 53, NULL, 1, 1500.00, 1500.00, 0.00),
(100, 94, 59, NULL, 2, 675.00, 750.00, 10.00),
(101, 95, 54, NULL, 3, 1800.00, 1800.00, 0.00),
(102, 96, 59, NULL, 1, 675.00, 750.00, 10.00);

-- --------------------------------------------------------

--
-- Table structure for table `order_tracking`
--

CREATE TABLE `order_tracking` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `status` varchar(100) NOT NULL,
  `location` varchar(255) NOT NULL,
  `message` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `sku` varchar(50) DEFAULT NULL,
  `name` varchar(100) DEFAULT NULL,
  `category` varchar(100) NOT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `discount` decimal(5,2) NOT NULL DEFAULT 0.00,
  `image` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `benefits` text DEFAULT NULL,
  `ingredients` text DEFAULT NULL,
  `how_to_use` text DEFAULT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `low_stock` int(11) DEFAULT 5,
  `status` enum('Active','Inactive') DEFAULT 'Active',
  `featured` enum('Yes','No') DEFAULT 'No',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `category_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `sku`, `name`, `category`, `price`, `discount`, `image`, `description`, `benefits`, `ingredients`, `how_to_use`, `stock`, `low_stock`, `status`, `featured`, `created_at`, `category_id`) VALUES
(39, 'g-f-w-123', 'Gentle Face Wash', 'Face Wash', 600.00, 15.00, 'facewash.jpg', 'Gentle cleanser for daily skincare.', 'Removes dirt, oil and impurities while keeping skin fresh.', 'Aloe Vera, Vitamin E', 'Apply on wet face, massage gently and rinse with water.', 9, 5, 'Active', 'No', '2026-07-28 05:17:50', 1),
(40, NULL, 'SPF 50 Sunscreen', 'Sunscreen', 799.00, 0.00, 'sunscreen.jpg', 'High protection sunscreen.', 'Protects skin from harmful UV rays.', 'Zinc Oxide, Vitamin E', 'Apply 15 minutes before going outside.', 7, 5, 'Active', 'No', '2026-07-28 05:17:50', 4),
(41, NULL, 'Vitamin C Serum', 'Face Wash', 999.00, 0.00, 'serum.jpg', 'Brightening facial serum.', 'Improves skin glow and reduces dark spots.', 'Vitamin C, Hyaluronic Acid', 'Apply 2–3 drops after cleansing.', 7, 5, 'Active', 'No', '2026-07-28 05:17:50', 1),
(42, 'b-l-01', 'Body Lotion', 'Moisturizer', 700.00, 0.00, 'body_lotion.jpg', 'Body moisturizing lotion.', 'Keeps skin soft and hydrated.', 'Shea Butter, Vitamin E', 'Apply daily after shower.', 9, 5, 'Inactive', 'No', '2026-07-28 05:17:50', 2),
(43, NULL, 'Daily Moisturizer', 'Moisturizer', 650.00, 0.00, 'moisturizer.jpg', 'Daily face moisturizer.', 'Provides all-day hydration.', 'Aloe Vera, Glycerin', 'Apply morning and night.', 11, 5, 'Active', 'No', '2026-07-28 05:17:50', 2),
(44, 'g-t-001', 'Green Tea', 'Face Wash', 350.00, 0.00, 'green_tea.jpg', 'Healthy green tea.', 'Rich in antioxidants.', 'Green Tea Leaves', 'Brew one tea bag in hot water.', 7, 5, 'Inactive', 'No', '2026-07-28 05:17:50', 15),
(45, NULL, 'Hair Growth Oil', 'Hair Growth Oil', 850.00, 0.00, 'growth_oil.jpg', 'Hair nourishment oil.', 'Reduces hair fall and strengthens roots.', 'Coconut Oil, Castor Oil', 'Massage scalp twice a week.', 7, 5, 'Active', 'No', '2026-07-28 05:17:50', NULL),
(46, NULL, 'Hair Serum', 'Hair Growth Oil', 950.00, 0.00, 'hair_serum.jpg', 'Anti-frizz hair serum.', 'Makes hair smooth and shiny.', 'Argan Oil', 'Apply a few drops on damp hair.', 7, 5, 'Active', 'No', '2026-07-28 05:17:50', 5),
(47, NULL, 'Hair Treatment Cream', 'Face Wash', 1200.00, 0.00, 'hair_treatment_cream.jpg', 'Repair treatment cream.', 'Repairs damaged hair.', 'Keratin Protein', 'Use once every week.', 8, 5, 'Active', 'No', '2026-07-28 05:17:50', 1),
(48, NULL, 'Nourishing Hair Conditioner', 'Hair Growth Oil', 650.00, 0.00, 'nourishing_hair_conditioner.jpg', 'Hair conditioner.', 'Leaves hair silky and soft.', 'Keratin, Vitamin B5', 'Apply after shampoo and rinse.', 8, 5, 'Active', 'No', '2026-07-28 05:17:50', 5),
(49, 'ke-sh-012', 'Keratin Shampoo', 'Hair Growth Oil', 1400.00, 0.00, 'keratin.jpg', 'Keratin hair Shampoo', 'Strengthens weak hair.', 'Keratin Protein', 'Use weekly.', 10, 5, 'Active', 'No', '2026-07-28 05:17:50', 5),
(50, NULL, 'Cleansing Milk', 'Face Wash', 450.00, 0.00, 'cleansing_milk.jpg', 'Gentle cleansing milk.', 'Removes makeup and dirt.', 'Milk Protein', 'Apply using cotton and wipe.', 12, 5, 'Active', 'No', '2026-07-28 05:17:50', 1),
(51, NULL, 'Facial Toner', 'Face Wash', 550.00, 0.00, 'toner.jpg', 'Refreshing toner.', 'Tightens pores.', 'Rose Water', 'Apply after cleansing.', 9, 5, 'Active', 'No', '2026-07-28 05:17:50', 1),
(52, NULL, 'Night Cream', 'Moisturizer', 850.00, 0.00, 'night_cream.jpg', 'Overnight cream.', 'Repairs skin while sleeping.', 'Vitamin E', 'Apply before bedtime.', 8, 5, 'Active', 'No', '2026-07-28 05:17:50', 2),
(53, NULL, 'Feminine Perfume', 'Perfume', 1500.00, 0.00, 'feminine_perfume.jpg', 'Floral perfume.', 'Long-lasting fragrance.', 'Essential Oils', 'Spray on pulse points.', 8, 5, 'Active', 'No', '2026-07-28 05:17:50', 6),
(54, NULL, 'FH Perfume', 'Perfume', 1800.00, 0.00, 'fh_perfume.jpg', 'Luxury perfume.', 'Premium fragrance.', 'Natural Essence', 'Spray lightly on body.', 3, 5, 'Active', 'No', '2026-07-28 05:17:50', 6),
(55, 'ma-nu-23', 'Marqman Perfume', 'Perfume', 1700.00, 1.21, 'marqman_perfume.jpg', 'Men\'s perfume.', 'Fresh woody fragrance.', 'Natural Oils', 'Spray on neck and wrists.', 6, 5, 'Active', 'No', '2026-07-28 05:17:50', 6),
(56, NULL, 'Hand Wash', 'Face Wash', 300.00, 0.00, 'handwash.jpg', 'Liquid hand wash.', 'Cleans hands effectively.', 'Aloe Vera', 'Use with water.', 8, 5, 'Active', 'No', '2026-07-28 05:17:50', 1),
(58, NULL, 'Dior', 'Makeup', 1200.00, 0.00, 'dior.jpg', 'Life is a journey of small steps; keep moving forward every day.\r\nHappiness grows when gratitude and kindness guide your actions.', NULL, NULL, NULL, 10, 5, 'Active', 'No', '2026-07-28 05:17:50', 7),
(59, 'n-i-03', 'Nivea Gentle', 'Face Wash', 750.00, 10.00, 'Nivea Gentle.jpg', 'Gentle face washes cleanse effectively without stripping natural oils, making them ideal for sensitive or dry skin.', '', '', '', 6, 5, 'Active', 'No', '2026-07-28 05:17:50', 1),
(60, 'b-u-0-2', 'Blush', '', 340.00, 10.00, 'product_1786428229_b3c313527b.jpg', 'The right blush can warm up your complexion, create the illusion of cheekbones, and even make you look younger. (Yes, really!) Here, the most flattering shades for fair, medium, olive, and dark skin.', 'The right blush can warm up your complexion, create the illusion of cheekbones, and even make you look younger. (Yes, really!) Here, the most flattering shades for fair, medium, olive, and dark skin.', 'The right blush can warm up your complexion, create the illusion of cheekbones, and even make you look younger. (Yes, really!) Here, the most flattering shades for fair, medium, olive, and dark skin.', 'The right blush can warm up your complexion, create the illusion of cheekbones, and even make you look younger. (Yes, really!) Here, the most flattering shades for fair, medium, olive, and dark skin.', 23, 5, 'Active', 'No', '2026-08-11 06:03:49', 15);

-- --------------------------------------------------------

--
-- Table structure for table `product_images`
--

CREATE TABLE `product_images` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `image` varchar(255) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_images`
--

INSERT INTO `product_images` (`id`, `product_id`, `image`, `sort_order`, `created_at`) VALUES
(3, 60, 'gallery_1791890811_dfeb6e7032.jpg', 0, '2026-10-13 11:26:51'),
(4, 60, 'gallery_1791890819_35cfe78689.jpg', 1, '2026-10-13 11:26:59'),
(7, 59, 'gallery_1791893456_3025bda115.jpg', 0, '2026-10-13 12:10:56'),
(8, 58, 'gallery_1791893577_6eeba70b42.jpg', 0, '2026-10-13 12:12:57'),
(9, 56, 'gallery_1791893607_3f80db0254.jpg', 0, '2026-10-13 12:13:27'),
(10, 55, 'gallery_1791893626_6bc858cbd6.jpg', 0, '2026-10-13 12:13:46'),
(11, 54, 'gallery_1791893727_fe2cdce181.jpg', 0, '2026-10-13 12:15:27'),
(12, 53, 'gallery_1791893743_154ea82060.jpg', 0, '2026-10-13 12:15:43'),
(13, 52, 'gallery_1791893767_85698d54f3.jpg', 0, '2026-10-13 12:16:07'),
(14, 51, 'gallery_1791893798_2e348cea88.jpg', 0, '2026-10-13 12:16:38'),
(15, 50, 'gallery_1791893818_54ee18be28.jpg', 0, '2026-10-13 12:16:58'),
(16, 49, 'gallery_1791893859_c6138c48c3.jpg', 0, '2026-10-13 12:17:39'),
(17, 48, 'gallery_1791893896_e32dc49aad.jpg', 0, '2026-10-13 12:18:16'),
(18, 47, 'gallery_1791893938_95ddba35d0.jpg', 0, '2026-10-13 12:18:58'),
(19, 46, 'gallery_1791893963_109f6b63da.jpg', 0, '2026-10-13 12:19:23'),
(20, 45, 'gallery_1791893993_658c7880e4.jpg', 0, '2026-10-13 12:19:53'),
(21, 43, 'gallery_1791894045_ab780876d2.jpg', 0, '2026-10-13 12:20:45'),
(22, 41, 'gallery_1791894080_c191445536.jpg', 0, '2026-10-13 12:21:20'),
(23, 40, 'gallery_1791894106_677320704d.jpg', 0, '2026-10-13 12:21:46'),
(24, 39, 'gallery_1791894129_64c724f3d5.jpg', 0, '2026-10-13 12:22:09'),
(25, 42, 'gallery_1791894675_4208cf476e.jpg', 0, '2026-10-13 12:31:15');

-- --------------------------------------------------------

--
-- Table structure for table `product_variants`
--

CREATE TABLE `product_variants` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `sku` varchar(100) DEFAULT NULL,
  `size` varchar(50) DEFAULT NULL,
  `color` varchar(50) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(5,2) NOT NULL DEFAULT 0.00,
  `stock` int(11) NOT NULL DEFAULT 0,
  `low_stock` int(11) NOT NULL DEFAULT 5,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_variants`
--

INSERT INTO `product_variants` (`id`, `product_id`, `sku`, `size`, `color`, `price`, `discount`, `stock`, `low_stock`, `status`, `created_at`) VALUES
(5, 60, '', 'big', 'red', 500.09, 20.00, 27, 7, 'Active', '2026-10-13 11:20:26'),
(6, 60, 'small', 'small', 'pink', 350.00, 10.00, 12, 9, 'Active', '2026-10-13 11:25:57');

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `rating` int(11) DEFAULT NULL CHECK (`rating` between 1 and 5),
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `user_name` varchar(100) DEFAULT NULL,
  `product_name` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`id`, `user_id`, `product_id`, `order_id`, `rating`, `comment`, `created_at`, `user_name`, `product_name`) VALUES
(1, 3, 58, NULL, 4, 'it is good', '2026-07-08 12:37:03', '', 'Dior'),
(2, 3, 40, NULL, 5, 'High protection sunscreen.', '2026-07-08 16:09:37', NULL, NULL),
(3, 3, 56, NULL, 3, 'Cleans hands effectively.', '2026-07-09 00:58:53', NULL, NULL),
(4, 5, 58, 26, 4, 'good', '2026-08-04 13:04:03', 'blue', 'Dior'),
(5, 14, 60, NULL, 5, 'Excellent', '2026-08-13 03:07:40', NULL, NULL),
(6, 5, 42, NULL, 5, 'Best ', '2026-08-20 01:54:46', NULL, NULL),
(7, 5, 60, 37, 5, '', '2026-09-24 05:54:08', 'blue', 'Blush');

-- --------------------------------------------------------

--
-- Table structure for table `staff`
--

CREATE TABLE `staff` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('staff','delivery_partner') NOT NULL DEFAULT 'staff',
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `profile_image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `staff`
--

INSERT INTO `staff` (`id`, `name`, `email`, `password`, `phone`, `role`, `status`, `profile_image`, `created_at`) VALUES
(1, 'ram', 'ram@gmail.com', '$2y$10$k0dTq10PtW6.PnnjsgQRTe489HZBSQyPYnLK6PsmQIOUh7RLSmg/2', '9733344455', 'staff', 'Active', NULL, '2026-08-17 08:30:04'),
(2, 'Aria', 'a@gmail.com', '$2y$10$V8KuQ9k.6au/xL0Yvi7SDeZH3UMvbWwduiFv8wXMcS6CJfP1gdQYa', '+9779869040965', 'delivery_partner', 'Active', 'staff_1790239888_ab4dd7ba3689.jpg', '2026-08-17 11:46:07'),
(3, 'Rosa Eveline', 'rosaeveline@gmail.com', '$2y$10$btkKi7Ojsj4u/OHgAAB8z.zuw8b1N3i5uDbvtczdVmjCow10qdKEW', '012345667', 'staff', 'Active', 'staff_1787114387_72b8f1377c.jpg', '2026-08-19 04:39:47'),
(4, 'River Theo', 'rivertheo@gmail.com', '$2y$10$BmYd6x97tnai2vBX0MVT1.6n9cLt/j.vqyLvKK8FezNH0yoAI1N5i', '9877777773', 'delivery_partner', 'Active', 'staff_1787114485_97043b2602.jpg', '2026-08-19 04:41:25'),
(5, 'Priyanka Rai', 'pr3024235432@gmail.com', '$2y$10$3OCxoAMeVe.xhHBsUDa6CuwfhTcjj7TlyHB2IBeC1GF9i802UBuqi', '98978675675', 'staff', 'Active', 'staff_1787190150_4c56089e9a.jpg', '2026-08-20 01:42:30');

-- --------------------------------------------------------

--
-- Table structure for table `tracking_history`
--

CREATE TABLE `tracking_history` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `status` varchar(50) NOT NULL,
  `location` varchar(100) NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tracking_history`
--

INSERT INTO `tracking_history` (`id`, `order_id`, `status`, `location`, `note`, `updated_at`, `created_at`) VALUES
(3, 8, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-07-11 13:04:10', '2026-07-12 09:11:59'),
(4, 9, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-07-11 13:06:46', '2026-07-12 09:11:59'),
(5, 10, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-07-11 13:12:32', '2026-07-12 09:11:59'),
(6, 11, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-07-11 13:48:33', '2026-07-12 09:11:59'),
(7, 9, 'Packed', 'GlowCare Warehouse', NULL, '2026-07-11 16:53:21', '2026-07-12 09:11:59'),
(8, 12, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-07-12 09:31:52', '2026-07-12 09:31:52'),
(9, 13, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-07-12 09:33:40', '2026-07-12 09:33:40'),
(10, 13, 'Order Placed', 'GlowCare Warehouse', '', '2026-07-12 10:47:57', '2026-07-12 10:47:57'),
(11, 14, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-07-14 12:44:27', '2026-07-14 12:44:27'),
(12, 15, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-07-14 12:45:14', '2026-07-14 12:45:14'),
(13, 16, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-07-15 00:40:58', '2026-07-15 00:40:58'),
(14, 17, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-07-15 01:09:52', '2026-07-15 01:09:52'),
(15, 18, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-07-15 01:13:15', '2026-07-15 01:13:15'),
(16, 19, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-07-19 12:01:49', '2026-07-19 12:01:49'),
(18, 21, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-07-19 12:03:40', '2026-07-19 12:03:40'),
(31, 21, 'Shipped', 'GlowCare Warehouse', '', '2026-07-30 06:58:37', '2026-07-30 06:58:37'),
(35, 21, 'Shipped', 'GlowCare Warehouse', '', '2026-07-30 07:05:38', '2026-07-30 07:05:38'),
(39, 21, 'Out for Delivery', 'GlowCare Warehouse', '', '2026-07-30 08:58:27', '2026-07-30 08:58:27'),
(40, 21, 'Delivered', 'GlowCare Warehouse', '', '2026-07-30 08:59:15', '2026-07-30 08:59:15'),
(41, 22, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-07-30 09:08:29', '2026-07-30 09:08:29'),
(42, 22, 'Out for Delivery', 'GlowCare Warehouse', '', '2026-07-30 09:09:30', '2026-07-30 09:09:30'),
(43, 22, 'Delivered', 'GlowCare Warehouse', '', '2026-07-30 12:13:08', '2026-07-30 12:13:08'),
(44, 22, 'Out for Delivery', 'GlowCare Warehouse', '', '2026-07-30 14:10:05', '2026-07-30 14:10:05'),
(45, 23, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-08-03 04:51:38', '2026-08-03 04:51:38'),
(46, 24, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-08-03 11:49:22', '2026-08-03 11:49:22'),
(47, 25, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-08-04 11:06:49', '2026-08-04 11:06:49'),
(48, 26, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-08-04 11:55:33', '2026-08-04 11:55:33'),
(49, 27, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-08-04 12:34:08', '2026-08-04 12:34:08'),
(50, 26, 'Out for Delivery', 'GlowCare Warehouse', 'it will be delivery soon', '2026-08-04 12:44:28', '2026-08-04 12:44:28'),
(51, 26, 'Delivered', 'GlowCare Warehouse', '', '2026-08-04 12:45:01', '2026-08-04 12:45:01'),
(52, 26, 'Delivered', 'GlowCare Warehouse', '', '2026-08-04 12:45:45', '2026-08-04 12:45:45'),
(53, 27, 'Processing', 'GlowCare Warehouse', '', '2026-08-05 02:06:28', '2026-08-05 02:06:28'),
(54, 27, 'Shipped', 'GlowCare Warehouse', '', '2026-08-05 02:06:45', '2026-08-05 02:06:45'),
(55, 27, 'Delivered', 'GlowCare Warehouse', '', '2026-08-05 02:07:23', '2026-08-05 02:07:23'),
(56, 28, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-08-05 02:08:46', '2026-08-05 02:08:46'),
(57, 29, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-08-05 02:12:08', '2026-08-05 02:12:08'),
(58, 30, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-08-08 05:20:49', '2026-08-08 05:20:49'),
(59, 31, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-08-08 05:42:01', '2026-08-08 05:42:01'),
(60, 32, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-08-09 05:00:03', '2026-08-09 05:00:03'),
(61, 33, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-08-09 05:01:01', '2026-08-09 05:01:01'),
(62, 32, 'Delivered', 'GlowCare Warehouse', '', '2026-08-09 05:04:27', '2026-08-09 05:04:27'),
(63, 34, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-08-11 05:56:25', '2026-08-11 05:56:25'),
(64, 35, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-08-12 02:54:38', '2026-08-12 02:54:38'),
(65, 36, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-08-12 02:55:56', '2026-08-12 02:55:56'),
(66, 37, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-08-12 05:17:13', '2026-08-12 05:17:13'),
(67, 37, 'Delivered', 'GlowCare Warehouse', '', '2026-08-12 15:36:49', '2026-08-12 15:36:49'),
(68, 38, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-08-13 01:29:49', '2026-08-13 01:29:49'),
(69, 39, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-08-13 02:49:40', '2026-08-13 02:49:40'),
(70, 39, 'Shipped', 'GlowCare Warehouse', '', '2026-08-13 03:02:28', '2026-08-13 03:02:28'),
(71, 39, 'Delivered', 'GlowCare Warehouse', '', '2026-08-13 03:03:37', '2026-08-13 03:03:37'),
(72, 40, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-08-13 12:51:03', '2026-08-13 12:51:03'),
(73, 40, 'Processing', 'GlowCare Warehouse', '', '2026-08-13 12:53:22', '2026-08-13 12:53:22'),
(74, 40, 'Shipped', 'GlowCare Warehouse', '', '2026-08-13 12:54:07', '2026-08-13 12:54:07'),
(75, 41, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-08-17 05:47:24', '2026-08-17 05:47:24'),
(76, 41, 'Assigned', 'GlowCare Warehouse', 'Order has been assigned to the delivery partner.', '2026-08-18 11:52:24', '2026-08-18 11:52:24'),
(77, 41, 'Shipped', 'GlowCare Warehouse', '', '2026-08-18 12:51:22', '2026-08-18 12:51:22'),
(78, 41, 'Delivered', 'GlowCare Warehouse', '', '2026-08-18 12:51:38', '2026-08-18 12:51:38'),
(79, 37, 'Shipped', 'GlowCare Warehouse', '', '2026-08-19 04:44:39', '2026-08-19 04:44:39'),
(80, 39, 'Delivered', 'GlowCare Warehouse', '', '2026-08-19 12:55:30', '2026-08-19 12:55:30'),
(81, 39, 'Delivered', 'GlowCare Warehouse', '', '2026-08-19 12:57:56', '2026-08-19 12:57:56'),
(82, 39, 'Delivered', 'GlowCare Warehouse', '', '2026-08-19 12:58:25', '2026-08-19 12:58:25'),
(83, 39, 'Delivered', 'GlowCare Warehouse', '', '2026-08-19 12:59:22', '2026-08-19 12:59:22'),
(84, 40, 'Out for Delivery', 'GlowCare Warehouse', '', '2026-08-19 13:02:52', '2026-08-19 13:02:52'),
(85, 42, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-08-19 13:11:28', '2026-08-19 13:11:28'),
(86, 43, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-08-19 13:30:01', '2026-08-19 13:30:01'),
(87, 44, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-08-19 13:33:47', '2026-08-19 13:33:47'),
(88, 44, 'Processing', 'GlowCare Warehouse', 'ggfdgfd', '2026-08-20 01:46:51', '2026-08-20 01:46:51'),
(89, 45, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-08-20 01:50:53', '2026-08-20 01:50:53'),
(90, 46, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-08-20 01:52:41', '2026-08-20 01:52:41'),
(91, 43, 'Processing', 'GlowCare Warehouse', '', '2026-08-20 01:57:50', '2026-08-20 01:57:50'),
(92, 43, 'Shipped', 'GlowCare Warehouse', '', '2026-08-20 01:58:22', '2026-08-20 01:58:22'),
(93, 46, 'Processing', 'GlowCare Warehouse', 'fgdgfsfd', '2026-08-20 01:59:57', '2026-08-20 01:59:57'),
(94, 47, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-08-20 03:09:32', '2026-08-20 03:09:32'),
(95, 48, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-08-20 03:34:24', '2026-08-20 03:34:24'),
(96, 48, 'Delivered', 'GlowCare Warehouse', '', '2026-08-23 10:32:13', '2026-08-23 10:32:13'),
(97, 48, 'Delivered', 'GlowCare Warehouse', '', '2026-08-23 10:32:27', '2026-08-23 10:32:27'),
(98, 35, 'Out for Delivery', 'GlowCare Warehouse', '', '2026-08-23 10:34:02', '2026-08-23 10:34:02'),
(99, 49, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-09-19 10:06:21', '2026-09-19 10:06:21'),
(100, 49, 'Processing', 'GlowCare Warehouse', '', '2026-09-19 10:08:03', '2026-09-19 10:08:03'),
(101, 49, 'Out for Delivery', 'GlowCare Warehouse', '', '2026-09-19 10:09:43', '2026-09-19 10:09:43'),
(102, 50, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-09-20 05:41:34', '2026-09-20 05:41:34'),
(103, 41, 'Shipped', 'GlowCare Warehouse', '', '2026-09-20 06:08:39', '2026-09-20 06:08:39'),
(104, 50, 'Processing', 'GlowCare Warehouse', '', '2026-09-23 04:54:20', '2026-09-23 04:54:20'),
(105, 46, 'Shipped', 'GlowCare Warehouse', '', '2026-09-24 07:39:27', '2026-09-24 07:39:27'),
(106, 46, 'Out for Delivery', 'GlowCare Warehouse', '', '2026-09-24 08:54:04', '2026-09-24 08:54:04'),
(107, 46, 'Delivered', 'GlowCare Warehouse', '', '2026-09-24 08:54:14', '2026-09-24 08:54:14'),
(108, 51, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-09-24 10:17:42', '2026-09-24 10:17:42'),
(109, 52, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-09-24 11:37:09', '2026-09-24 11:37:09'),
(110, 53, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-09-26 13:44:21', '2026-09-26 13:44:21'),
(111, 53, 'Processing', 'GlowCare Warehouse', '', '2026-09-26 13:47:17', '2026-09-26 13:47:17'),
(112, 53, 'Out for Delivery', 'GlowCare Warehouse', '', '2026-09-26 13:47:50', '2026-09-26 13:47:50'),
(113, 54, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-10-13 07:14:19', '2026-10-13 07:14:19'),
(114, 55, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-10-13 08:15:22', '2026-10-13 08:15:22'),
(115, 56, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-10-20 07:01:05', '2026-10-20 07:01:05'),
(116, 57, 'Order Placed', 'GlowCare Warehouse', 'Your order has been received successfully.', '2026-10-25 04:34:14', '2026-10-25 04:34:14'),
(117, 63, 'Shipped', 'GlowCare Warehouse', '', '2026-11-21 05:42:17', '2026-11-21 05:42:17'),
(118, 64, 'Delivered', 'GlowCare Warehouse', 'thank you for your purchase', '2026-11-22 03:17:02', '2026-11-22 03:17:02'),
(119, 91, 'Shipped', 'GlowCare Warehouse', '', '2026-11-23 01:03:48', '2026-11-23 01:03:48');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `birthday` date DEFAULT NULL,
  `gender` varchar(10) DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `province` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `google_id` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `phone`, `password`, `birthday`, `gender`, `profile_image`, `created_at`, `province`, `city`, `address`, `google_id`) VALUES
(5, 'blue', 'blue@gmail.com', '9832113445', '$2y$10$OdYWuwEprhFRSV4y1yKyVuHeZfChVXg0QNIFYcqWRvrZWVkuRmwFm', '2004-05-12', 'Female', 'profile_5_98f049967541699c.jpg', '2026-07-18 07:26:46', 'Bagmati', 'kathmundu', 'LALITPUR', NULL),
(9, 'liana blue', 'blueliana8@gmail.com', '9821342211', '$2y$10$SwAZIrBqeVNudV2dMUKLMOx1edOcT1MJSW6N.mdYo5VFwJZn3B6Om', NULL, NULL, 'profile_1786193011_9073.jpg', '2026-08-08 12:43:31', 'Bagmati Province', 'Kathmandu', 'kathmandu', NULL),
(10, 'e x', 'example1@gmail.com', '9800000000', '$2y$10$1JI6IbYEyU6TeD5/bjNog.hXfWmUaQH1VGEHyLeeFPyZ8yEgu5IiG', NULL, NULL, 'profile_1786251396_1440.jpg', '2026-08-09 04:56:36', 'Koshi Province', 'Kathmandu', 'kathmandu', NULL),
(11, 'A B', 'ab@gmail.com', '9812345678', '$2y$10$vl1/R27XZa51yHyAH3aPhuN02fxl25qpt9/1OSRwvLymMobsnZRzC', NULL, NULL, 'profile_1786424319_1278.jpg', '2026-08-11 04:58:39', 'Bagmati Province', 'kathmundu', 'kathmundu', NULL),
(12, 'e s', 'es@gmail.com', '9866666666', '$2y$10$PS5tE3BCS60T7B94wygX9eeZPcFt4LANlzmSCFKuFw.XZo84QX.ae', NULL, NULL, '', '2026-08-12 02:38:36', 'Bagmati Province', 'lalitpur', 'LALITPUR', NULL),
(13, 'R D', 'rd@gmail.com', '9821342211', '$2y$10$jSBMIZ9.XTbqkKXElzAFNuSTjDKEKa/AWaukzJ7/4C/MIj2Yzml.W', NULL, NULL, 'profile_1786549228_8794.jpg', '2026-08-12 15:40:28', 'Bagmati Province', 'lalitpur', 'LALITPUR', NULL),
(14, 'Niruta Basnet', 'nirutabasnet2005@gmail.com', '9808283616', '$2y$10$rNH/Gs/O7f1sXPQRpip0XuuFNgjEI6ydTMT6E9TeXJCb2mZRpz8My', NULL, NULL, 'profile_1786589248_1256.png', '2026-08-13 02:47:28', 'Bagmati Province', 'lalitpur', 'bohoratar safaleswor mandir', NULL),
(15, 'C A', 'ca@gmail.com', '9877777777', '$2y$10$sPPcZYP3hLf1LjbLR0xox.zyqEEVqKPGuEqBVHRQ5qInYBLbAtte.', NULL, NULL, '', '2026-08-13 12:47:54', 'Bagmati Province', 'lalitpur', 'LALITPUR', NULL),
(17, 'test test', 'test@test.com', '9876543214', '$2y$10$M5yGGp/OyyZMNLImCsI5au7aMWz74zKvT.dVnpgSrlYEyQ4TiJfZ6', NULL, NULL, 'profile_1786672388_4213.jpg', '2026-08-14 01:53:08', 'Bagmati Province', 'lalitpur', 'LALITPUR', NULL),
(20, 'Rachita Deshar', 'rachitadeshar321@gmail.com', '99821342212', '$2y$10$PrRErt0bOQwTPbvs66oF1.f.6nAq6kuljPXeKBLUVjCCaeUm68BWy', NULL, NULL, 'profile_1787195242_9244.jpg', '2026-08-20 03:07:22', 'Bagmati Province', 'lalitpur', 'LALITPUR', NULL),
(21, 'Bunu Nagarkoti', 'nagarkotibunu6@gmail.com', '9761517561', '$2y$10$Q4Y6xXOos4R.Rbd0eRiKR.NGdBjfQfJBgCZ6qZA9HFbHSaD68w.Ru', NULL, NULL, 'profile_1787196799_2661.jpg', '2026-08-20 03:33:19', 'Bagmati Province', 'lalitpur', 'LALITPUR', NULL),
(22, 'Rachita Deshar', 'desharrachita@gmail.com', NULL, '$2y$10$kW.AAzQNVg3OR8qLYXRDs.5/8g587jyEFKrCC.HUOufaYZDvs.dr2', NULL, NULL, 'https://lh3.googleusercontent.com/a/ACg8ocJWukvaH9Dv-XlieR5hYCG1GRL0hY7fGl6bCAOl01N3vQJvEw=s96-c', '2026-08-20 03:37:49', NULL, NULL, NULL, '100336191658002892264'),
(23, 'test test test test', 'testtesttest@gmail.com', '9877554321', '$2y$10$V3gEbxAD1mQQXfjhJl3DyetOpmeqQ.1wFgGP5v.tT4m6du3J5Qp0K', NULL, NULL, 'profile_1791876430_3875.jpg', '2026-10-13 07:27:10', 'Koshi Province', 'lalitpur', 'LALITPUR', NULL),
(24, 'Sophia A', 'asophia@gmail.com', '9855003321', '$2y$10$2oadDAS/bVkiNDSrMMYmV.IO7VPp5yqIyV5ACR7mjkbdfxmbL8jz.', NULL, 'Female', 'profile_1795317149_7856.jpg', '2026-11-22 03:12:29', 'Bagmati', 'kathmundu', 'Kathmandu', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `variant_images`
--

CREATE TABLE `variant_images` (
  `id` int(11) NOT NULL,
  `variant_id` int(11) NOT NULL,
  `image` varchar(255) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `bill_settings`
--
ALTER TABLE `bill_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `buy_later`
--
ALTER TABLE `buy_later`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_buy_later_user_product` (`user_id`,`product_id`);

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_cart_user` (`user_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `delivery_partners`
--
ALTER TABLE `delivery_partners`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `inventory_history`
--
ALTER TABLE `inventory_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `newsletter_subscribers`
--
ALTER TABLE `newsletter_subscribers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_recipient` (`recipient_type`,`recipient_id`),
  ADD KEY `idx_order` (`order_id`),
  ADD KEY `idx_read` (`is_read`),
  ADD KEY `idx_notifications_recipient` (`recipient_type`,`recipient_id`,`is_read`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD KEY `idx_orders_user_status` (`user_id`,`status`),
  ADD KEY `idx_orders_tracking` (`tracking_status`);

--
-- Indexes for table `order_cancellations`
--
ALTER TABLE `order_cancellations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_cancellations_order` (`order_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `idx_order_items_variant_id` (`variant_id`),
  ADD KEY `idx_order_items_order` (`order_id`);

--
-- Indexes for table `order_tracking`
--
ALTER TABLE `order_tracking`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sku` (`sku`),
  ADD KEY `fk_category` (`category_id`),
  ADD KEY `idx_products_status` (`status`),
  ADD KEY `idx_products_category_status` (`category_id`,`status`);

--
-- Indexes for table `product_images`
--
ALTER TABLE `product_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `product_variants`
--
ALTER TABLE `product_variants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_variant_sku` (`sku`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `idx_variants_product_status` (`product_id`,`status`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_product` (`user_id`,`product_id`),
  ADD KEY `idx_reviews_product` (`product_id`);

--
-- Indexes for table `staff`
--
ALTER TABLE `staff`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `tracking_history`
--
ALTER TABLE `tracking_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `idx_tracking_order` (`order_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `variant_images`
--
ALTER TABLE `variant_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `variant_id` (`variant_id`),
  ADD KEY `idx_variant_images_variant` (`variant_id`,`sort_order`,`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `bill_settings`
--
ALTER TABLE `bill_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `buy_later`
--
ALTER TABLE `buy_later`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=117;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `delivery_partners`
--
ALTER TABLE `delivery_partners`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `inventory_history`
--
ALTER TABLE `inventory_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `newsletter_subscribers`
--
ALTER TABLE `newsletter_subscribers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=102;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=97;

--
-- AUTO_INCREMENT for table `order_cancellations`
--
ALTER TABLE `order_cancellations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=103;

--
-- AUTO_INCREMENT for table `order_tracking`
--
ALTER TABLE `order_tracking`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=61;

--
-- AUTO_INCREMENT for table `product_images`
--
ALTER TABLE `product_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `product_variants`
--
ALTER TABLE `product_variants`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `staff`
--
ALTER TABLE `staff`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `tracking_history`
--
ALTER TABLE `tracking_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=120;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `variant_images`
--
ALTER TABLE `variant_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `inventory_history`
--
ALTER TABLE `inventory_history`
  ADD CONSTRAINT `inventory_history_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_order_items_variant` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `product_images`
--
ALTER TABLE `product_images`
  ADD CONSTRAINT `product_images_product_fk` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `product_variants`
--
ALTER TABLE `product_variants`
  ADD CONSTRAINT `fk_product_variants_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `tracking_history`
--
ALTER TABLE `tracking_history`
  ADD CONSTRAINT `tracking_history_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `variant_images`
--
ALTER TABLE `variant_images`
  ADD CONSTRAINT `fk_variant_images_variant` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
