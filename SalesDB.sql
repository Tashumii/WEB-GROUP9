-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Nov 08, 2026 at 06:37 AM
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
-- Database: `SalesDB`
--

-- --------------------------------------------------------

--
-- Table structure for table `auth_attempts`
--

CREATE TABLE `auth_attempts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `action` enum('login','register') NOT NULL DEFAULT 'login',
  `username` varchar(100) NOT NULL DEFAULT '',
  `ip_address` varchar(45) NOT NULL,
  `success` tinyint(1) NOT NULL DEFAULT 0,
  `attempted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `auth_attempts`
--

INSERT INTO `auth_attempts` (`id`, `action`, `username`, `ip_address`, `success`, `attempted_at`) VALUES
(15, 'register', 'bugtest_zdvuht', '127.0.0.1', 1, '2026-11-05 18:31:01'),
(16, 'login', 'bugstaff_rxdxfo', '127.0.0.1', 1, '2026-11-05 18:31:28'),
(17, 'login', 'bugtest_zdvuht', '127.0.0.1', 1, '2026-11-05 18:31:28'),
(18, 'login', 'bugtest_zdvuht', '127.0.0.1', 1, '2026-11-05 18:31:29'),
(19, 'login', 'bugtest_zdvuht', '127.0.0.1', 1, '2026-11-05 18:31:51'),
(20, 'login', 'bugstaff_rxdxfo', '127.0.0.1', 1, '2026-11-05 18:31:52'),
(21, 'login', 'bugtest_zdvuht', '127.0.0.1', 1, '2026-11-05 18:31:52'),
(22, 'login', 'bugstaff_rxdxfo', '127.0.0.1', 1, '2026-11-05 18:31:52'),
(23, 'login', 'bugtest_zdvuht', '127.0.0.1', 1, '2026-11-05 18:32:25'),
(24, 'login', 'bugtest_zdvuht', '127.0.0.1', 1, '2026-11-05 18:32:59'),
(36, 'login', 'ice_seller', '::1', 1, '2026-11-06 03:42:36'),
(37, 'register', 'tester123', '::1', 1, '2026-11-06 03:45:43'),
(38, 'login', 'tester123', '::1', 1, '2026-11-06 04:19:38'),
(39, 'login', 'tester123', '::1', 1, '2026-11-06 05:09:44'),
(40, 'login', 'tester123', '::1', 0, '2026-11-06 05:46:52'),
(41, 'login', 'tester123', '::1', 1, '2026-11-06 05:47:00'),
(42, 'login', 'tester123', '::1', 1, '2026-11-06 05:50:33'),
(43, 'login', 'tester123', '::1', 0, '2026-11-06 05:58:13'),
(44, 'login', 'tester123', '::1', 1, '2026-11-06 05:58:18'),
(45, 'login', 'tester123', '::1', 1, '2026-11-06 06:34:08'),
(46, 'register', 'testuser123', '127.0.0.1', 1, '2026-11-06 07:02:37'),
(47, 'login', 'tester123', '::1', 0, '2026-11-06 07:03:48'),
(48, 'login', 'tester123', '::1', 0, '2026-11-06 07:04:53'),
(49, 'login', 'tester123', '::1', 0, '2026-11-06 07:04:56'),
(50, 'login', 'tester123', '::1', 0, '2026-11-06 07:04:56'),
(51, 'login', 'tester123', '::1', 0, '2026-11-06 07:04:57'),
(52, 'register', 'logintest1793948942', '127.0.0.1', 1, '2026-11-06 07:09:02'),
(53, 'login', 'logintest1793948942', '127.0.0.1', 1, '2026-11-06 07:09:02'),
(54, 'login', 'logintest1793948942', '127.0.0.1', 0, '2026-11-06 07:09:03'),
(55, 'register', 'fulltest1793948963', '127.0.0.1', 1, '2026-11-06 07:09:23'),
(56, 'register', 'fulltest1793948982', '127.0.0.1', 1, '2026-11-06 07:09:42'),
(57, 'register', 'fulltest1793949005', '127.0.0.1', 1, '2026-11-06 07:10:06'),
(58, 'register', 'qwerty', '::1', 1, '2026-11-06 07:16:13'),
(59, 'login', 'tester123', '::1', 1, '2026-11-06 07:22:27'),
(65, 'login', 'tester123', '::1', 1, '2026-11-06 08:08:13'),
(66, 'login', 'tester123', '::1', 0, '2026-11-06 15:00:52'),
(67, 'login', 'tester123', '::1', 0, '2026-11-06 15:00:56'),
(68, 'login', 'tester123', '::1', 0, '2026-11-06 15:00:56'),
(69, 'login', 'tester123', '::1', 0, '2026-11-06 15:00:56'),
(70, 'login', 'tester123', '::1', 0, '2026-11-06 15:00:57'),
(71, 'login', 'qwerty123', '::1', 0, '2026-11-06 15:14:11'),
(72, 'login', 'qwerty', '::1', 0, '2026-11-06 15:14:17'),
(73, 'login', 'qwerty', '::1', 1, '2026-11-06 15:14:22'),
(74, 'login', 'tester123', '::1', 0, '2026-11-07 07:11:13'),
(75, 'login', 'qwerty', '::1', 1, '2026-11-07 07:12:05'),
(76, 'login', 'qwerty', '::1', 1, '2026-11-07 07:13:05'),
(77, 'login', 'yunsu_kainan', '::1', 1, '2026-11-07 07:20:28');

-- --------------------------------------------------------

--
-- Table structure for table `businesses`
--

CREATE TABLE `businesses` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `businesses`
--

INSERT INTO `businesses` (`id`, `name`, `created_at`) VALUES
(1, 'School Supplies near at BSU', '2026-11-04 05:36:08'),
(2, 'School Supplies near at Caltex', '2026-11-04 05:36:08'),
(4, 'Ice Seller', '2026-11-05 09:14:22'),
(13, 'BugTest Biz', '2026-11-05 18:31:01'),
(14, 'BugTest Second', '2026-11-05 18:31:52'),
(15, 'xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx', '2026-11-05 18:32:25'),
(18, 'test', '2026-11-06 03:43:20'),
(19, 'tindahan', '2026-11-06 03:46:01'),
(20, 'kainan', '2026-11-06 03:46:28'),
(24, 'Kainan ni Mariel', '2026-11-06 15:14:36'),
(25, 'School Supplies', '2026-11-06 15:16:03');

-- --------------------------------------------------------

--
-- Table structure for table `memberships`
--

CREATE TABLE `memberships` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `business_id` int(11) NOT NULL,
  `role` enum('owner','admin','staff') NOT NULL DEFAULT 'staff',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `memberships`
--

INSERT INTO `memberships` (`id`, `user_id`, `business_id`, `role`, `is_active`, `created_by`, `created_at`) VALUES
(6, 5, 4, 'owner', 1, NULL, '2026-11-05 16:29:41'),
(38, 30, 13, 'owner', 1, 30, '2026-11-05 18:31:01'),
(39, 31, 13, 'admin', 0, 30, '2026-11-05 18:31:02'),
(40, 30, 14, 'owner', 1, 30, '2026-11-05 18:31:52'),
(41, 30, 15, 'owner', 1, 30, '2026-11-05 18:32:25'),
(44, 5, 18, 'owner', 1, 5, '2026-11-06 03:43:20'),
(45, 34, 18, 'staff', 1, 5, '2026-11-06 03:44:17'),
(46, 35, 19, 'owner', 1, 35, '2026-11-06 03:46:01'),
(47, 35, 20, 'owner', 1, 35, '2026-11-06 03:46:28'),
(48, 36, 19, 'staff', 1, 35, '2026-11-06 03:48:01'),
(52, 42, 24, 'owner', 1, 42, '2026-11-06 15:14:36'),
(53, 42, 25, 'owner', 1, 42, '2026-11-06 15:16:03'),
(54, 46, 24, 'staff', 1, 42, '2026-11-07 07:18:36');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `business_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `category` varchar(100) NOT NULL DEFAULT 'General',
  `price` decimal(10,2) NOT NULL,
  `stock_qty` int(11) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `business_id`, `name`, `category`, `price`, `stock_qty`, `status`, `created_at`) VALUES
(25, 1, 'ballpen', 'General', 10.00, 50, 'active', '2026-11-05 17:18:26'),
(32, 13, 'Ballpen Test V2', 'Writing', 16.00, 39, 'active', '2026-11-05 18:31:01'),
(34, 13, 'Staff Product', 'Writing', 99.00, 5, 'active', '2026-11-05 18:31:28'),
(35, 14, 'SecondBiz Item', 'General', 10.00, 20, 'active', '2026-11-05 18:31:52'),
(36, 13, 'TextPrice', 'General', 0.00, 0, 'active', '2026-11-05 18:32:25'),
(37, 20, 'Adobo', 'General', 60.00, 119, 'active', '2026-11-06 03:49:00'),
(38, 19, 'Ballpen', 'General', 15.00, 119, 'active', '2026-11-06 03:50:03'),
(41, 25, 'ballpen', 'School Supplies', 15.00, 9, 'active', '2026-11-07 07:14:18');

-- --------------------------------------------------------

--
-- Table structure for table `rate_limits`
--

CREATE TABLE `rate_limits` (
  `limit_key` varchar(120) NOT NULL,
  `window_start` timestamp NOT NULL DEFAULT current_timestamp(),
  `hits` int(11) NOT NULL DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rate_limits`
--

INSERT INTO `rate_limits` (`limit_key`, `window_start`, `hits`, `updated_at`) VALUES
('ip:127.0.0.1', '2026-11-06 07:37:58', 24, '2026-11-06 07:38:15'),
('ip:::1', '2026-11-07 07:20:42', 32, '2026-11-07 07:20:53');

-- --------------------------------------------------------

--
-- Table structure for table `sales`
--

CREATE TABLE `sales` (
  `id` int(11) NOT NULL,
  `business_id` int(11) NOT NULL,
  `recorded_by` int(11) DEFAULT NULL,
  `item_type` enum('product','service') NOT NULL,
  `item_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `unit_price` decimal(10,2) NOT NULL,
  `total` decimal(10,2) NOT NULL,
  `sold_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sales`
--

INSERT INTO `sales` (`id`, `business_id`, `recorded_by`, `item_type`, `item_id`, `quantity`, `unit_price`, `total`, `sold_at`) VALUES
(6, 13, 30, 'product', 32, 2, 15.50, 31.00, '2026-11-05 18:31:01'),
(7, 13, 30, 'service', 8, 3, 5.00, 15.00, '2026-11-05 18:31:01'),
(8, 13, 30, 'product', 32, 1, 16.00, 16.00, '2026-11-05 18:31:28'),
(9, 13, 30, 'service', 8, 2, 5.00, 10.00, '2026-11-05 18:32:25'),
(10, 20, 35, 'product', 37, 1, 60.00, 60.00, '2026-11-06 03:49:10'),
(11, 19, 35, 'product', 38, 1, 15.00, 15.00, '2026-11-06 03:50:08'),
(16, 25, 42, 'product', 41, 1, 15.00, 15.00, '2026-11-07 07:14:30');

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `id` int(11) NOT NULL,
  `business_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `charged_per` varchar(50) NOT NULL DEFAULT 'Page',
  `price` decimal(10,2) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`id`, `business_id`, `name`, `charged_per`, `price`, `description`, `status`, `created_at`) VALUES
(8, 13, 'Print Test', 'Page', 5.00, 'test', 'active', '2026-11-05 18:31:01');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(254) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `two_factor_secret` text DEFAULT NULL,
  `two_factor_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `two_factor_recovery_codes` text DEFAULT NULL,
  `two_factor_last_used` bigint DEFAULT NULL,
  `two_factor_confirmed_at` timestamp NULL DEFAULT NULL,
  `last_login_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password_hash`, `is_active`, `must_change_password`, `last_login_at`, `created_at`, `updated_at`) VALUES
(5, 'ice_seller', '$2y$10$chtAnZimxCcRd3rb4eWHDOaRo/FhVdiB4.7x/z5H6GMg.RsAhM6na', 1, 0, '2026-11-06 03:42:36', '2026-11-05 09:14:23', '2026-11-06 03:42:36'),
(30, 'bugtest_zdvuht', '$2y$10$Bj6j8FP7OGuE//iFoqy8vuBkTEMjJugPrlKVifW2tTfvx9jpk0/Aq', 1, 0, '2026-11-05 18:32:59', '2026-11-05 18:31:01', '2026-11-05 18:32:59'),
(31, 'bugstaff_rxdxfo', '$2y$10$5ENUOqAaIv5vWVMcXtRmve3hLGaqBW.f/Wg3O18ImHb3iQtLDcusO', 1, 0, '2026-11-05 18:31:52', '2026-11-05 18:31:02', '2026-11-05 18:31:52'),
(34, 'test', '$2y$10$HZT1aAgmnplXVqH24bJOweczAMXIigdwSJOt0IgERwQjSj08/kuxC', 1, 0, NULL, '2026-11-06 03:44:17', '2026-11-06 03:44:17'),
(35, 'tester123', '$2y$10$Q4MuDiCOQ4QRPayzzbByEeevdw/QZUXd2eP1ZsW96u3WT92WsHDdO', 1, 0, '2026-11-06 08:08:13', '2026-11-06 03:45:43', '2026-11-06 08:08:13'),
(36, 'marian', '$2y$10$.I8lr16pL/LeyQGSnYOfxOHk/OvJ6LZ/0D2JbW/belw3ppT4MNLi6', 1, 0, NULL, '2026-11-06 03:48:01', '2026-11-06 03:48:01'),
(37, 'testuser123', '$2y$10$b6QBM1oK6r0IwDuOBSbAkujW7ofhlxnazJWxiTUI20MM6uzEAmt2e', 1, 0, NULL, '2026-11-06 07:02:37', '2026-11-06 07:02:37'),
(38, 'logintest1793948942', '$2y$10$mamKhdl6Oj7Vw8e/FNSA0.c.ak5ec2mXsVSOhK0NEXnSOa2Uv.26e', 1, 0, '2026-11-06 07:09:02', '2026-11-06 07:09:02', '2026-11-06 07:09:02'),
(39, 'fulltest1793948963', '$2y$10$rTWrTo4Zd4ZfyhozQ6sp/uSR/lyxtBqKwplpEPARZLHOobT7f8Vf.', 1, 0, NULL, '2026-11-06 07:09:23', '2026-11-06 07:09:23'),
(40, 'fulltest1793948982', '$2y$10$wv3CYvo0cbTvNTGrIW3B0eE.z5ldzqSK1EcjK3TuCtczzJ9Ft08Ym', 1, 0, NULL, '2026-11-06 07:09:42', '2026-11-06 07:09:42'),
(41, 'fulltest1793949005', '$2y$10$FgCwTyeyFTNWeRG9HOaIE.3AOb7cd7ZvGZN8pM0SZznsj/NScnJXi', 1, 0, NULL, '2026-11-06 07:10:06', '2026-11-06 07:10:06'),
(42, 'qwerty', '$2y$10$QHYCHru04Ppy8RYGUtbdEuQ9JcYDJBYOZSCLYlsKYfW.wMB6qrLpm', 1, 0, '2026-11-07 07:13:05', '2026-11-06 07:16:13', '2026-11-07 07:13:05'),
(46, 'yunsu_kainan', '$2y$10$nKVQ0VhjHvtG6x9159unm.ShFyGs8Dn8x3tHBOdD9QAQUB5uZnr2i', 1, 0, '2026-11-07 07:20:28', '2026-11-07 07:18:36', '2026-11-07 07:20:28');

-- --------------------------------------------------------

--
-- Table structure for table `user_sessions`
--

CREATE TABLE `user_sessions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `session_hash` char(64) NOT NULL,
  `user_id` int(11) NOT NULL,
  `ip_address` varchar(45) NOT NULL DEFAULT '',
  `user_agent` varchar(500) NOT NULL DEFAULT '',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_seen_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `expires_at` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
  `revoked_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_sessions`
--

INSERT INTO `user_sessions` (`id`, `session_hash`, `user_id`, `ip_address`, `user_agent`, `created_at`, `last_seen_at`, `expires_at`, `revoked_at`) VALUES
(12, 'a2b63e4f41bc9314b8d96c8c23f015974a40f0b03e2e989acc6f00eaa2602915', 5, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 03:42:36', '2026-11-06 03:43:20', '2026-11-06 11:42:36', '2026-11-06 03:43:20'),
(13, '2185f85a61756221fa6d04f2d36055809fa4aa0922dac27b090f3f76271b8897', 5, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 03:43:20', '2026-11-06 03:44:30', '2026-11-06 11:43:20', '2026-11-06 03:44:30'),
(14, '8980b5ae72a5995dbffe2b89dbfed4f65780c9f96fac2ce280abbf91df570a6e', 5, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 03:44:30', '2026-11-06 03:45:02', '2026-11-06 11:44:30', '2026-11-06 03:45:02'),
(15, '47becd35c8cca38c97f7dc26c94507448df52bcec1c278e1f029becb1fbfbb96', 35, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 03:45:43', '2026-11-06 03:46:01', '2026-11-06 11:45:43', '2026-11-06 03:46:01'),
(16, '80e373ad79c0d362a26becdc0a42b884bfa5023cd3ec9f76863bea4f8358fef1', 35, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 03:46:01', '2026-11-06 03:46:28', '2026-11-06 11:46:01', '2026-11-06 03:46:28'),
(17, '2fc376d0942d170b9ba34a96a4af63476d9cffb2ccc2bdbaaae3a3a38183f195', 35, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 03:46:28', '2026-11-06 03:46:41', '2026-11-06 11:46:28', '2026-11-06 03:46:41'),
(18, 'a0540d38849181192522a3b687a00f1d5b91384e69971eb0c213cff5df0a575e', 35, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 03:46:41', '2026-11-06 03:46:50', '2026-11-06 11:46:41', '2026-11-06 03:46:50'),
(19, 'c9195948edd9b68c4278b035d4adb0dd8d04806b78b208b46e8b85039cd6dee5', 35, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 03:46:50', '2026-11-06 03:47:13', '2026-11-06 11:46:50', '2026-11-06 03:47:13'),
(20, 'beee14a8fbfc0d99fa4c218479e64bfc0751f4a315191b078ccc05b61f405c09', 35, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 03:47:13', '2026-11-06 03:48:08', '2026-11-06 11:47:13', '2026-11-06 03:48:08'),
(21, 'e0d41ce2299aaebc15e446a72c7478bd9e0cb81815933c9ed99b3fb26966e4c0', 35, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 03:48:08', '2026-11-06 03:49:20', '2026-11-06 11:48:08', '2026-11-06 03:49:20'),
(22, '33cebeb13312c6e57e2f3f13a6e0063a7fa56a3a2e6918808adeaf260c5dac71', 35, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 03:49:20', '2026-11-06 03:50:19', '2026-11-06 11:49:20', '2026-11-06 03:50:19'),
(23, '08eb36879f2675144962e45441bf9e2c0122252dfbfefb91f16ba9d74ad4dddf', 35, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 03:50:19', '2026-11-06 03:50:20', '2026-11-06 11:50:19', '2026-11-06 03:50:20'),
(24, '74a40cf4b8dd77ddacb20e7d473e66652da51b4bb45b0a817ba0cacb2df6eef5', 35, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 03:50:20', '2026-11-06 03:50:22', '2026-11-06 11:50:20', '2026-11-06 03:50:22'),
(25, '90637eb4c18d78eaa9002e1d580886cdb67ae0d108d76c0fda340a5dc7fa54e6', 35, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 03:50:22', '2026-11-06 03:50:26', '2026-11-06 11:50:22', '2026-11-06 03:50:26'),
(26, 'e6ee89e9b996acba48278c54b456726ac87ea2149821c389d8b46932695cc68d', 35, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 03:50:26', '2026-11-06 03:50:28', '2026-11-06 11:50:26', '2026-11-06 03:50:28'),
(27, '6170e034db89b53e05919c7c11558fa0b77779cb817e43159406f80fdd1d50e2', 35, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 03:50:28', '2026-11-06 03:51:11', '2026-11-06 11:50:28', '2026-11-06 03:51:11'),
(28, 'c77b6c49d2da0b850bd256d0207fbbd98ce4c7ce310a685089f19c36deedd738', 35, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 04:19:38', '2026-11-06 04:19:49', '2026-11-06 12:19:38', '2026-11-06 04:19:49'),
(29, '9829b3f2d7635ac2a72407b5f82d6eabbb5d40573b90a6ef8ac289c842ddcabb', 35, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 04:19:49', '2026-11-06 04:19:55', '2026-11-06 12:19:49', '2026-11-06 04:19:55'),
(30, 'fc0261882fe0f379f0258d61bbd9bca3b38208303a5be324412f364c31bd5f81', 35, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 04:19:55', '2026-11-06 04:25:06', '2026-11-06 12:19:55', '2026-11-06 04:25:06'),
(31, '37b64445e87c1196aeebc1e4fe872dd64293f6c8005ed3d3ea0be825a3fd7da7', 35, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 04:25:06', '2026-11-06 04:25:13', '2026-11-06 12:25:06', '2026-11-06 04:25:13'),
(32, 'fd5a7d5154089a8a40485d2518e32f35f080948fdef855c30c6aa4dfcd7c3792', 35, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 04:25:13', '2026-11-06 04:47:40', '2026-11-06 12:25:13', '2026-11-06 04:47:40'),
(33, '26e2b681172037204747ecf5813cfb1b0bfb4af2382dcd9cb06eb3a86349de45', 35, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 05:09:44', '2026-11-06 05:09:52', '2026-11-06 13:09:44', '2026-11-06 05:09:52'),
(34, '7d6b17fe2da31f0f2f22ebb3df0ea701f8c55b4341871e676aeb56013747aaa2', 35, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 05:47:00', '2026-11-06 05:48:29', '2026-11-06 13:47:00', '2026-11-06 05:48:29'),
(35, '84c31abc0ce9b519739fc0f18d2721bfa8584c978aae78c5a19a8735ea55bbdf', 35, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 05:50:33', '2026-11-06 05:52:21', '2026-11-06 13:50:33', '2026-11-06 05:52:21'),
(36, '9ac4bed1ad684b69bdffa7a90013dc4a930cce1f69ad5d23a0f7a50ac1af61f4', 35, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 05:52:21', '2026-11-06 05:52:23', '2026-11-06 13:52:21', '2026-11-06 05:52:23'),
(37, '4b7bc31b68f5c91ae79e929ce4e64630c0c518d41aa2f367e68cfd7403d33b9a', 35, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 05:52:23', '2026-11-06 05:52:42', '2026-11-06 13:52:23', '2026-11-06 05:52:42'),
(38, '38d48df0cc9f337448bec490b4b89e092c2730b8b7369a9089c18d75170c426e', 35, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 05:58:18', '2026-11-06 06:13:51', '2026-11-06 13:58:18', '2026-11-06 06:13:51'),
(39, 'f8521d739a9d67fd0c34dbd4b3fe41aa838cd942d3f4b5c9861f6d1c68a0cf47', 35, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 06:34:08', '2026-11-06 06:43:06', '2026-11-06 14:34:08', '2026-11-06 06:43:06'),
(40, '293d416bb6c62398ee1711899e1bd50207746e565f3ac0bf69cf93398fc16984', 37, '127.0.0.1', 'curl/8.5.0', '2026-11-06 07:02:37', '2026-11-06 07:02:37', '2026-11-06 15:02:37', NULL),
(41, '0c8190d07bc142af5755c0578a4fb27897aa38378188033cb3f719d4e63c4400', 38, '127.0.0.1', 'curl/8.5.0', '2026-11-06 07:09:02', '2026-11-06 07:09:02', '2026-11-06 15:09:02', NULL),
(42, '0fd3c5a95f583af14fe1b07777b6cfeb74c24d8a30202807f2ca6709266bbe9e', 38, '127.0.0.1', 'curl/8.5.0', '2026-11-06 07:09:02', '2026-11-06 07:09:03', '2026-11-06 15:09:02', NULL),
(43, '16050b054596e9a3177b895967662d667fa70dca02fd0ec2cdf5c3b1b01a3387', 39, '127.0.0.1', 'curl/8.5.0', '2026-11-06 07:09:23', '2026-11-06 07:09:23', '2026-11-06 15:09:23', NULL),
(44, '9370b9dcce8e968401229194a2a197bc67333241cd3b28a584ee41e5f1cdd096', 40, '127.0.0.1', 'curl/8.5.0', '2026-11-06 07:09:42', '2026-11-06 07:09:42', '2026-11-06 15:09:42', NULL),
(45, 'c3bcd2403c8312d1f64efe3e4bf355985157e80577d1ce50e6a93e6fc69d6487', 41, '127.0.0.1', 'curl/8.5.0', '2026-11-06 07:10:06', '2026-11-06 07:10:06', '2026-11-06 15:10:06', NULL),
(46, '37a99c6cc7f153771cf475d7241f4fd5db849b71212094bf69fbde00df3a4909', 42, '::1', 'Mozilla/5.0 (Linux; Android 16; Pixel 10) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Mobile Safari/537.36', '2026-11-06 07:16:13', '2026-11-06 07:22:15', '2026-11-06 15:16:13', '2026-11-06 07:22:15'),
(47, 'f12881e2ef4d4366e57e6f8e3f3eaeef96d0e84d22cc7094e2dca3f7f82a606d', 35, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 07:22:27', '2026-11-06 07:23:01', '2026-11-06 15:22:27', '2026-11-06 07:23:01'),
(48, 'a56a452d3407b2d9c19ac321aae10cb6653d2d54c214003ffa5bc74e95455af3', 35, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 07:23:01', '2026-11-06 07:35:53', '2026-11-06 15:23:01', NULL),
(55, '34775369eb0e5d5c26fb7e066035124aa347bc11ff5a118fe1bde622be3d0782', 35, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 08:08:13', '2026-11-06 08:08:13', '2026-11-06 16:08:13', NULL),
(56, 'ec3b481890da55916ce0db0182b842507335d0145c6d42d81ed38d7a932d94c5', 42, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 15:14:22', '2026-11-06 15:14:36', '2026-11-06 23:14:22', '2026-11-06 15:14:36'),
(57, 'c08ec70b3b6d02d2c51c5f876876c4f31d83eb4580fde2b7d400e2fa3dd12265', 42, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 15:14:36', '2026-11-06 15:16:03', '2026-11-06 23:14:36', '2026-11-06 15:16:03'),
(58, '8506c0cab75ebe36fb882f7ae2ebc1da4b9a866b49df2d7ace537d3330607391', 42, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-06 15:16:03', '2026-11-06 15:19:41', '2026-11-06 23:16:03', '2026-11-06 15:19:41'),
(59, '6b1d1bb2548541594b8f2ef56e74d44653c5f681026b0f5713590b29325d951f', 42, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-07 07:12:05', '2026-11-07 07:12:18', '2026-11-07 15:12:05', '2026-11-07 07:12:18'),
(60, '9d073daae9e8062543afd61c5e5c86caeda59b991e0a1456c23969529c7c5b2d', 42, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-07 07:12:18', '2026-11-07 07:12:20', '2026-11-07 15:12:18', '2026-11-07 07:12:20'),
(61, '0e58f56b46cd7c2a06a2c818eec93f6900e4a81fcb75204872d9530963bb216f', 42, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-07 07:12:20', '2026-11-07 07:12:56', '2026-11-07 15:12:20', '2026-11-07 07:12:56'),
(62, 'dbe602d3d9af8c47a7b50cc837c9b2d908dd1aa8b212a2d012a605dade4d3d13', 42, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-07 07:13:05', '2026-11-07 07:13:13', '2026-11-07 15:13:05', '2026-11-07 07:13:13'),
(63, '182dd0019b145de17da08630d6eb375d26f4ab577dd60bded1049058d77e5f24', 42, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-07 07:13:13', '2026-11-07 07:14:45', '2026-11-07 15:13:13', '2026-11-07 07:14:45'),
(64, '606323852db8630fb52a5f2a45fcdae1856e90b0e7abdd0941282b79dfeba0f5', 42, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-07 07:14:45', '2026-11-07 07:14:49', '2026-11-07 15:14:45', '2026-11-07 07:14:49'),
(65, 'd29c5d1d8389bb49357041382473f8bb408e8ab3442a14c97504fad07b0f7849', 42, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-07 07:14:49', '2026-11-07 07:15:12', '2026-11-07 15:14:49', '2026-11-07 07:15:12'),
(66, 'bf91158571c053bde17811770eaa92e6639b291068c515f5ec77803224b1279a', 42, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-07 07:15:12', '2026-11-07 07:19:52', '2026-11-07 15:15:12', '2026-11-07 07:19:52'),
(67, '48664e8db63388bf916f4b55799acb020d33492e336fbfa8f24e5bf39a17bbb4', 42, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-07 07:19:52', '2026-11-07 07:20:11', '2026-11-07 15:19:52', '2026-11-07 07:20:11'),
(68, 'f7c715fc2d6a514be715f30706d2267c1b614b8c05287bd2e0eabadd28fa6432', 42, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-07 07:20:11', '2026-11-07 07:20:18', '2026-11-07 15:20:11', '2026-11-07 07:20:18'),
(69, '67ad98ae90f8d89cc73291fad82a5079c6107f705a7c2fd8ea019917466709bb', 46, '::1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-07 07:20:28', '2026-11-07 07:20:28', '2026-11-07 15:20:28', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `auth_attempts`
--
ALTER TABLE `auth_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_attempts_lookup` (`action`,`username`,`ip_address`,`attempted_at`),
  ADD KEY `idx_attempts_ip` (`ip_address`,`attempted_at`);

--
-- Indexes for table `businesses`
--
ALTER TABLE `businesses`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `memberships`
--
ALTER TABLE `memberships`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_membership` (`user_id`,`business_id`),
  ADD KEY `idx_membership_business_role` (`business_id`,`role`,`is_active`),
  ADD KEY `idx_membership_user` (`user_id`,`is_active`),
  ADD KEY `fk_memberships_created_by` (`created_by`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_products_business` (`business_id`),
  ADD KEY `idx_products_status` (`status`);

--
-- Indexes for table `rate_limits`
--
ALTER TABLE `rate_limits`
  ADD PRIMARY KEY (`limit_key`);

--
-- Indexes for table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_sales_recorded_by` (`recorded_by`),
  ADD KEY `idx_sales_business` (`business_id`),
  ADD KEY `idx_sales_sold_at` (`sold_at`),
  ADD KEY `idx_sales_type` (`item_type`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_services_business` (`business_id`),
  ADD KEY `idx_services_status` (`status`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_user_sessions_hash` (`session_hash`),
  ADD KEY `idx_user_sessions_user` (`user_id`,`revoked_at`,`expires_at`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `auth_attempts`
--
ALTER TABLE `auth_attempts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=78;

--
-- AUTO_INCREMENT for table `businesses`
--
ALTER TABLE `businesses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `memberships`
--
ALTER TABLE `memberships`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=55;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT for table `sales`
--
ALTER TABLE `sales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT for table `user_sessions`
--
ALTER TABLE `user_sessions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=70;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `memberships`
--
ALTER TABLE `memberships`
  ADD CONSTRAINT `fk_memberships_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_memberships_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_memberships_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `fk_sales_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_sales_recorded_by` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `services`
--
ALTER TABLE `services`
  ADD CONSTRAINT `fk_services_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD CONSTRAINT `fk_user_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
