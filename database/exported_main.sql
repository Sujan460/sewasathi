-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Jul 31, 2026 at 02:16 PM
-- Server version: 8.4.7
-- PHP Version: 8.3.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sewasathi`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

DROP TABLE IF EXISTS `bookings`;
CREATE TABLE IF NOT EXISTS `bookings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `customer_id` int NOT NULL,
  `worker_id` int NOT NULL,
  `category_id` int NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `booking_date` date NOT NULL,
  `booking_time` time NOT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `status` enum('pending','accepted','rejected','on_the_way','in_progress','completed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `warranty_expires_at` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `customer_id` (`customer_id`),
  KEY `worker_id` (`worker_id`),
  KEY `category_id` (`category_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `customer_id`, `worker_id`, `category_id`, `description`, `address`, `booking_date`, `booking_time`, `amount`, `status`, `warranty_expires_at`, `created_at`, `updated_at`) VALUES
(1, 2, 2, 1, 'my all home light got deffected', 'Pokhara-30', '2026-07-17', '19:31:00', 500.00, 'completed', NULL, '2026-07-12 13:44:26', '2026-07-12 13:45:49'),
(2, 6, 3, 1, 'My house has short circuit , so i need repairing.', 'pokhara-30 , Sishuwa Chowk', '2026-07-19', '02:30:00', 490.00, 'completed', '2026-08-02', '2026-07-18 07:38:43', '2026-07-18 07:41:06'),
(3, 6, 3, 1, 'wwe', 'wwe', '2026-07-24', '23:03:00', 490.00, 'completed', '2026-08-03', '2026-07-19 09:11:06', '2026-07-19 09:15:42'),
(4, 6, 3, 1, 'www', 'w', '2026-07-26', '22:22:00', 440.00, 'completed', '2026-08-03', '2026-07-19 09:33:23', '2026-07-19 09:34:41'),
(5, 6, 3, 1, 'sort circuit', 'Pokhara-30', '2026-07-22', '03:02:00', 440.00, 'completed', '2026-08-05', '2026-07-21 06:48:10', '2026-07-21 06:51:08'),
(6, 6, 7, 6, 'my scooter is not starting', 'kathmandu', '2026-07-29', '22:22:00', 352.00, 'pending', NULL, '2026-07-27 03:15:50', '2026-07-27 03:15:50'),
(7, 6, 4, 2, 'i want to add a new tank', 'kathmandu', '2026-07-30', '22:22:00', 792.00, 'pending', NULL, '2026-07-27 03:17:42', '2026-07-27 03:17:42'),
(8, 6, 4, 2, 'i want to add a new tank', 'kathmandu', '2026-07-30', '22:22:00', 792.00, 'pending', NULL, '2026-07-27 03:17:42', '2026-07-27 03:17:42');

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

DROP TABLE IF EXISTS `contact_messages`;
CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('new','read','resolved') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'new',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_reports`
--

DROP TABLE IF EXISTS `job_reports`;
CREATE TABLE IF NOT EXISTS `job_reports` (
  `id` int NOT NULL AUTO_INCREMENT,
  `booking_id` int NOT NULL,
  `worker_id` int NOT NULL,
  `work_done` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `changes_made` text COLLATE utf8mb4_unicode_ci,
  `labour_cost` decimal(10,2) NOT NULL DEFAULT '0.00',
  `material_cost` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total_charge` decimal(10,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `booking_id` (`booking_id`),
  KEY `worker_id` (`worker_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `membership_payments`
--

DROP TABLE IF EXISTS `membership_payments`;
CREATE TABLE IF NOT EXISTS `membership_payments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `plan_id` int NOT NULL,
  `transaction_uuid` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `method` enum('esewa','esewa_manual') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'esewa_manual',
  `status` enum('pending','complete','failed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `esewa_ref_id` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `raw_response` text COLLATE utf8mb4_unicode_ci,
  `proof_reference` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `proof_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `verified_by` int DEFAULT NULL,
  `rejection_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `paid_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `transaction_uuid` (`transaction_uuid`),
  KEY `user_id` (`user_id`),
  KEY `plan_id` (`plan_id`),
  KEY `fk_mem_payments_verified_by` (`verified_by`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `membership_payments`
--

INSERT INTO `membership_payments` (`id`, `user_id`, `plan_id`, `transaction_uuid`, `amount`, `method`, `status`, `esewa_ref_id`, `raw_response`, `proof_reference`, `proof_image`, `verified_by`, `rejection_reason`, `created_at`, `paid_at`) VALUES
(1, 6, 2, 'MEM-20260718073915-defeb493', 499.00, 'esewa_manual', 'complete', NULL, NULL, NULL, NULL, 1, NULL, '2026-07-18 07:39:15', '2026-07-19 09:14:37');

-- --------------------------------------------------------

--
-- Table structure for table `membership_plans`
--

DROP TABLE IF EXISTS `membership_plans`;
CREATE TABLE IF NOT EXISTS `membership_plans` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `duration_days` int NOT NULL DEFAULT '30',
  `discount_percent` tinyint UNSIGNED NOT NULL DEFAULT '0',
  `perks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `membership_plans`
--

INSERT INTO `membership_plans` (`id`, `name`, `price`, `duration_days`, `discount_percent`, `perks`, `status`) VALUES
(1, 'Free', 0.00, 36500, 0, 'Standard booking, pay per service', 'active'),
(2, 'Premium', 499.00, 30, 10, '10% off every booking, priority support', 'active');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=51 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `is_read`, `created_at`) VALUES
(1, 3, 'You\'re verified on SewaSathi!', 'Hi Ram Gurung,Your documents have been reviewed and approved. Your profile is now visible to customers.', 0, '2026-07-12 13:42:58'),
(2, 3, 'You\'re verified on SewaSathi!', 'Hi Ram Gurung,Your documents have been reviewed and approved. Your profile is now visible to customers.', 0, '2026-07-12 13:43:03'),
(3, 3, 'You\'re verified on SewaSathi!', 'Hi Ram Gurung,Your documents have been reviewed and approved. Your profile is now visible to customers.', 0, '2026-07-12 13:43:08'),
(4, 3, 'You\'re verified on SewaSathi!', 'Hi Ram Gurung,Your documents have been reviewed and approved. Your profile is now visible to customers.', 0, '2026-07-12 13:43:15'),
(5, 3, 'You\'re verified on SewaSathi!', 'Hi Ram Gurung,Your documents have been reviewed and approved. Your profile is now visible to customers.', 0, '2026-07-12 13:43:20'),
(6, 3, 'New booking request', 'You have a new booking request for 2026-07-17 at 19:31.', 0, '2026-07-12 13:44:26'),
(7, 2, 'Booking update', 'Your booking was accepted by the professional.', 1, '2026-07-12 13:45:37'),
(8, 2, 'Booking update', 'Your professional is on the way.', 1, '2026-07-12 13:45:41'),
(9, 2, 'Booking update', 'Your professional has started the job.', 1, '2026-07-12 13:45:45'),
(10, 2, 'Booking update', 'Your professional has completed the job.', 1, '2026-07-12 13:45:49'),
(11, 5, 'You\'re verified on SewaSathi!', 'Hi Sujan Khanal,Your documents have been reviewed and approved. Your profile is now visible to customers.', 1, '2026-07-18 07:31:07'),
(12, 5, 'You\'re verified on SewaSathi!', 'Hi Sujan Khanal,Your documents have been reviewed and approved. Your profile is now visible to customers.', 1, '2026-07-18 07:31:11'),
(13, 5, 'You\'re verified on SewaSathi!', 'Hi Sujan Khanal,Your documents have been reviewed and approved. Your profile is now visible to customers.', 1, '2026-07-18 07:31:16'),
(14, 5, 'You\'re verified on SewaSathi!', 'Hi Sujan Khanal,Your documents have been reviewed and approved. Your profile is now visible to customers.', 1, '2026-07-18 07:31:20'),
(15, 5, 'You\'re verified on SewaSathi!', 'Hi Sujan Khanal,Your documents have been reviewed and approved. Your profile is now visible to customers.', 1, '2026-07-18 07:31:25'),
(16, 5, 'New booking request', 'You have a new booking request for 2026-07-19 at 02:30.', 1, '2026-07-18 07:38:43'),
(17, 6, 'Booking update', 'Your booking was accepted by the professional.', 1, '2026-07-18 07:40:53'),
(18, 6, 'Booking update', 'Your professional is on the way.', 1, '2026-07-18 07:40:58'),
(19, 6, 'Booking update', 'Your professional has started the job.', 1, '2026-07-18 07:41:02'),
(20, 6, 'Booking update', 'Your professional has completed the job.', 1, '2026-07-18 07:41:06'),
(21, 1, 'Subscription payment awaiting verification', 'Sujan Khanal submitted payment ref \'1234\' for the Premium subscription.', 0, '2026-07-19 09:09:41'),
(22, 1, 'Subscription payment awaiting verification', 'Sujan Khanal submitted payment ref \'1234\' for the Premium subscription.', 0, '2026-07-19 09:09:50'),
(23, 5, 'New booking request', 'You have a new booking request for 2026-07-24 at 23:03.', 1, '2026-07-19 09:11:06'),
(24, 6, 'Booking update', 'Your booking was accepted by the professional.', 1, '2026-07-19 09:12:59'),
(25, 6, 'Booking update', 'Your professional is on the way.', 1, '2026-07-19 09:13:02'),
(26, 1, 'New withdrawal request', 'A worker requested a withdrawal of Rs 400.00.', 0, '2026-07-19 09:13:31'),
(27, 5, 'Withdrawal update', 'Your withdrawal of Rs 400.00 was approved and will be sent shortly.', 0, '2026-07-19 09:14:23'),
(28, 5, 'Withdrawal update', 'Rs 400.00 has been sent to your account.', 0, '2026-07-19 09:14:30'),
(29, 5, 'Subscription activated', 'Your Premium subscription is now active.', 0, '2026-07-19 09:14:35'),
(30, 6, 'Membership activated', 'Your Premium membership is now active.', 1, '2026-07-19 09:14:37'),
(31, 5, 'Subscription activated', 'Your Premium subscription is now active.', 0, '2026-07-19 09:14:39'),
(32, 6, 'Booking update', 'Your professional has started the job.', 1, '2026-07-19 09:15:39'),
(33, 6, 'Booking update', 'Your professional has completed the job.', 1, '2026-07-19 09:15:42'),
(34, 5, 'New booking request', 'You have a new booking request for 2026-07-26 at 22:22.', 0, '2026-07-19 09:33:23'),
(35, 1, 'New warranty claim', 'A warranty claim was filed for booking #3.', 0, '2026-07-19 09:33:53'),
(36, 6, 'Booking update', 'Your booking was accepted by the professional.', 1, '2026-07-19 09:34:29'),
(37, 6, 'Booking update', 'Your professional is on the way.', 1, '2026-07-19 09:34:36'),
(38, 6, 'Booking update', 'Your professional has started the job.', 1, '2026-07-19 09:34:38'),
(39, 6, 'Booking update', 'Your professional has completed the job.', 1, '2026-07-19 09:34:41'),
(40, 4, 'You\'re verified on SewaSathi!', 'Hi Rojan Timilsina,Your documents have been reviewed and approved. Your profile is now visible to customers.', 0, '2026-07-21 05:27:46'),
(41, 7, 'You\'re verified on SewaSathi!', 'Hi Binish Acharya,Your documents have been reviewed and approved. Your profile is now visible to customers.', 0, '2026-07-21 05:27:51'),
(42, 7, 'You\'re verified on SewaSathi!', 'Hi Binish Acharya,Your documents have been reviewed and approved. Your profile is now visible to customers.', 0, '2026-07-21 05:27:57'),
(43, 5, 'New booking request', 'You have a new booking request for 2026-07-22 at 03:02.', 0, '2026-07-21 06:48:10'),
(44, 6, 'Booking update', 'Your booking was accepted by the professional.', 0, '2026-07-21 06:50:53'),
(45, 6, 'Booking update', 'Your professional is on the way.', 0, '2026-07-21 06:50:59'),
(46, 6, 'Booking update', 'Your professional has started the job.', 0, '2026-07-21 06:51:05'),
(47, 6, 'Booking update', 'Your professional has completed the job.', 0, '2026-07-21 06:51:08'),
(48, 7, 'New booking request', 'You have a new booking request for 2026-07-29 at 22:22.', 0, '2026-07-27 03:15:50'),
(49, 4, 'New booking request', 'You have a new booking request for 2026-07-30 at 22:22.', 0, '2026-07-27 03:17:42'),
(50, 4, 'New booking request', 'You have a new booking request for 2026-07-30 at 22:22.', 0, '2026-07-27 03:17:42');

-- --------------------------------------------------------

--
-- Table structure for table `otp_verifications`
--

DROP TABLE IF EXISTS `otp_verifications`;
CREATE TABLE IF NOT EXISTS `otp_verifications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `otp_code` varchar(6) COLLATE utf8mb4_unicode_ci NOT NULL,
  `purpose` enum('registration','password_reset') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'registration',
  `expires_at` datetime NOT NULL,
  `verified` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=45 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `otp_verifications`
--

INSERT INTO `otp_verifications` (`id`, `user_id`, `otp_code`, `purpose`, `expires_at`, `verified`, `created_at`) VALUES
(1, 2, '686610', 'registration', '2026-07-12 09:28:41', 0, '2026-07-12 09:18:41'),
(2, 2, '494892', 'registration', '2026-07-12 09:28:42', 0, '2026-07-12 09:18:42'),
(3, 2, '773648', 'registration', '2026-07-12 09:28:43', 0, '2026-07-12 09:18:43'),
(4, 2, '917210', 'registration', '2026-07-12 09:28:43', 0, '2026-07-12 09:18:43'),
(5, 2, '657466', 'registration', '2026-07-12 09:28:43', 0, '2026-07-12 09:18:43'),
(6, 2, '392143', 'registration', '2026-07-12 09:28:46', 0, '2026-07-12 09:18:46'),
(7, 2, '420061', 'registration', '2026-07-12 09:28:47', 0, '2026-07-12 09:18:47'),
(8, 2, '761821', 'registration', '2026-07-12 09:28:50', 0, '2026-07-12 09:18:50'),
(9, 2, '646684', 'registration', '2026-07-12 09:45:13', 0, '2026-07-12 09:35:13'),
(10, 2, '099350', 'registration', '2026-07-12 09:45:14', 0, '2026-07-12 09:35:14'),
(11, 2, '912427', 'registration', '2026-07-12 09:45:36', 0, '2026-07-12 09:35:36'),
(12, 2, '570821', 'registration', '2026-07-12 09:45:38', 0, '2026-07-12 09:35:38'),
(13, 2, '227950', 'registration', '2026-07-12 09:45:38', 0, '2026-07-12 09:35:38'),
(14, 2, '690353', 'registration', '2026-07-12 09:47:56', 0, '2026-07-12 09:37:56'),
(15, 2, '815918', 'registration', '2026-07-12 09:49:50', 0, '2026-07-12 09:39:50'),
(16, 2, '124979', 'registration', '2026-07-12 09:49:56', 0, '2026-07-12 09:39:56'),
(17, 2, '095648', 'registration', '2026-07-12 09:52:21', 0, '2026-07-12 09:42:21'),
(18, 2, '726030', 'registration', '2026-07-12 09:52:23', 0, '2026-07-12 09:42:23'),
(19, 2, '415425', 'registration', '2026-07-12 09:52:30', 0, '2026-07-12 09:42:30'),
(20, 2, '329647', 'registration', '2026-07-12 09:52:32', 0, '2026-07-12 09:42:32'),
(21, 2, '176007', 'registration', '2026-07-12 09:52:32', 0, '2026-07-12 09:42:32'),
(22, 2, '662274', 'registration', '2026-07-12 09:56:23', 0, '2026-07-12 09:46:23'),
(23, 2, '867813', 'registration', '2026-07-12 09:56:26', 1, '2026-07-12 09:46:26'),
(24, 3, '919306', 'registration', '2026-07-12 13:51:26', 1, '2026-07-12 13:41:26'),
(25, 3, '555451', 'registration', '2026-07-12 13:51:28', 0, '2026-07-12 13:41:28'),
(26, 4, '530478', 'registration', '2026-07-18 07:29:08', 0, '2026-07-18 07:19:08'),
(27, 4, '966484', 'registration', '2026-07-18 07:29:10', 0, '2026-07-18 07:19:10'),
(28, 4, '826643', 'registration', '2026-07-18 07:29:18', 0, '2026-07-18 07:19:18'),
(29, 4, '919322', 'registration', '2026-07-18 07:32:24', 0, '2026-07-18 07:22:24'),
(30, 4, '233704', 'registration', '2026-07-18 07:32:28', 0, '2026-07-18 07:22:28'),
(31, 4, '338295', 'registration', '2026-07-18 07:32:32', 0, '2026-07-18 07:22:32'),
(32, 4, '435392', 'registration', '2026-07-18 07:32:32', 0, '2026-07-18 07:22:32'),
(33, 4, '709003', 'registration', '2026-07-18 07:32:58', 0, '2026-07-18 07:22:58'),
(34, 4, '759261', 'registration', '2026-07-18 07:35:41', 0, '2026-07-18 07:25:41'),
(35, 4, '278172', 'registration', '2026-07-18 07:35:44', 0, '2026-07-18 07:25:44'),
(36, 5, '852368', 'registration', '2026-07-18 07:39:45', 1, '2026-07-18 07:29:45'),
(37, 5, '640835', 'password_reset', '2026-07-18 07:43:01', 1, '2026-07-18 07:33:01'),
(38, 6, '064579', 'registration', '2026-07-18 07:46:20', 1, '2026-07-18 07:36:20'),
(39, 4, '829841', 'registration', '2026-07-21 03:54:54', 0, '2026-07-21 03:44:54'),
(40, 7, '768632', 'registration', '2026-07-21 05:33:50', 0, '2026-07-21 05:23:50'),
(41, 7, '898904', 'registration', '2026-07-21 05:33:55', 0, '2026-07-21 05:23:55'),
(42, 7, '992062', 'registration', '2026-07-21 05:35:56', 1, '2026-07-21 05:25:56'),
(43, 8, '066443', 'registration', '2026-07-21 06:53:05', 0, '2026-07-21 06:43:05'),
(44, 8, '242870', 'registration', '2026-07-21 06:53:12', 0, '2026-07-21 06:43:12');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
CREATE TABLE IF NOT EXISTS `payments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `booking_id` int NOT NULL,
  `transaction_uuid` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `commission_rate` decimal(5,2) NOT NULL DEFAULT '10.00',
  `platform_commission` decimal(10,2) NOT NULL DEFAULT '0.00',
  `worker_payout` decimal(10,2) NOT NULL DEFAULT '0.00',
  `method` enum('esewa','esewa_manual','cash') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'esewa_manual',
  `esewa_ref_id` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('pending','complete','failed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `raw_response` text COLLATE utf8mb4_unicode_ci,
  `proof_reference` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `proof_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `verified_by` int DEFAULT NULL,
  `rejection_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `paid_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `transaction_uuid` (`transaction_uuid`),
  KEY `booking_id` (`booking_id`),
  KEY `fk_payments_verified_by` (`verified_by`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `booking_id`, `transaction_uuid`, `amount`, `commission_rate`, `platform_commission`, `worker_payout`, `method`, `esewa_ref_id`, `status`, `raw_response`, `proof_reference`, `proof_image`, `verified_by`, `rejection_reason`, `created_at`, `paid_at`) VALUES
(1, 1, 'CASH-20260712134553-1', 500.00, 10.00, 50.00, 450.00, 'cash', NULL, 'complete', NULL, NULL, NULL, NULL, NULL, '2026-07-12 13:45:53', '2026-07-12 13:45:53'),
(2, 2, 'CASH-20260718074113-2', 490.00, 10.00, 49.00, 441.00, 'cash', NULL, 'complete', NULL, NULL, NULL, NULL, NULL, '2026-07-18 07:41:13', '2026-07-18 07:41:13'),
(3, 3, '20260719091606-c82b9b39', 490.00, 10.00, 0.00, 0.00, 'esewa', NULL, 'pending', NULL, NULL, NULL, NULL, NULL, '2026-07-19 09:16:06', NULL),
(4, 4, '20260719093605-cfce80f5', 440.00, 10.00, 0.00, 0.00, 'esewa', NULL, 'pending', NULL, NULL, NULL, NULL, NULL, '2026-07-19 09:36:05', NULL),
(5, 4, '20260719093658-88aae7c5', 440.00, 10.00, 0.00, 0.00, 'esewa', NULL, 'pending', NULL, NULL, NULL, NULL, NULL, '2026-07-19 09:36:58', NULL),
(6, 4, '20260719094105-756e01af', 440.00, 10.00, 0.00, 0.00, 'esewa', NULL, 'pending', NULL, NULL, NULL, NULL, NULL, '2026-07-19 09:41:05', NULL),
(7, 5, '20260727030837-f521b209', 440.00, 10.00, 0.00, 0.00, 'esewa', NULL, 'pending', NULL, NULL, NULL, NULL, NULL, '2026-07-27 03:08:37', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

DROP TABLE IF EXISTS `reviews`;
CREATE TABLE IF NOT EXISTS `reviews` (
  `id` int NOT NULL AUTO_INCREMENT,
  `booking_id` int NOT NULL,
  `worker_id` int NOT NULL,
  `customer_id` int NOT NULL,
  `rating` tinyint UNSIGNED NOT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `booking_id` (`booking_id`),
  KEY `worker_id` (`worker_id`),
  KEY `customer_id` (`customer_id`)
) ;

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`id`, `booking_id`, `worker_id`, `customer_id`, `rating`, `comment`, `created_at`) VALUES
(1, 2, 3, 6, 5, 'He is so , friendly and co operative.', '2026-07-19 09:11:42');

-- --------------------------------------------------------

--
-- Table structure for table `service_categories`
--

DROP TABLE IF EXISTS `service_categories`;
CREATE TABLE IF NOT EXISTS `service_categories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `icon` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT 0xF09F94A7,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `service_categories`
--

INSERT INTO `service_categories` (`id`, `name`, `icon`, `status`) VALUES
(1, 'Electrician', '⚡', 'active'),
(2, 'Plumber', '🚿', 'active'),
(3, 'Carpenter', '🪚', 'active'),
(4, 'Painter', '🖌️', 'active'),
(5, 'Cleaner', '🧹', 'active'),
(6, 'Mechanic', '🔧', 'active'),
(7, 'Appliance Repair', '🔌', 'active');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('customer','worker','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'customer',
  `status` enum('pending','active','suspended') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `phone`, `password_hash`, `role`, `status`, `created_at`) VALUES
(1, 'SewaSathi Admin', 'admin@sewasathi.com', NULL, '$2y$10$F3uymWNrLrvhNt4o1uX2zeUdDrjTFR60fs9xT7PCeZgFSvnSvWpNu', 'admin', 'active', '2026-07-12 03:49:14'),
(2, 'Sujan Khanal', 'sujankhanal10k@gmail.com', '9762565547', '$2y$10$e6fPXUH.iG6mLBJGsijuFuo52iGE.ETBncLMgMmtpoiLDX30Cq.zG', 'customer', 'active', '2026-07-12 09:18:41'),
(3, 'Ram Gurung', 'sujankhanalpc@gmail.com', '9762565547', '$2y$10$pkCK.RQalvwZFg7PChyhHOy9ayxN6DG96c8Dh79yA21CD.MsAo4pO', 'worker', 'active', '2026-07-12 13:41:26'),
(4, 'Rojan Timilsina', 'rojantimilsina25@gmail.com', '9762565547', '$2y$10$18nYaI/ZmswLDnaSmLVqEez0pS7ZzjnBi96xdAYCTw/4qJfA/PzTm', 'worker', 'pending', '2026-07-18 07:19:08'),
(5, 'Sujan Khanal', 'parbatkhanal73@gmail.com', '9762565547', '$2y$10$MD2qDFaa.sEkn39ZnwH2WO2ZKLjDACSq5XCSIFkplFddWRMo4KnBS', 'worker', 'active', '2026-07-18 07:29:45'),
(6, 'Suman', 'kdbdebruyne177@gmail.com', '', '$2y$10$a4iNd2guRU2VVHjnPtvEfuGPFjjzs6Y7LbKhClDpawHlDCtzUcFnS', 'customer', 'active', '2026-07-18 07:36:20'),
(7, 'Binish Acharya', 'shrbinish@gmail.com', '9800000000', '$2y$10$9sw85VWepjUtNocvYE.gluKo7lNmgNTRvxB8Tz2gos4hv4w85ZWJK', 'worker', 'active', '2026-07-21 05:23:50'),
(8, 'ram', 'rojantimilsina52@gmail.com', '9877777777', '$2y$10$JqKLoEIXFAkW8KTGj24L/u0u7ddG635SEaLrg0B2BWZWVPEW2NGmO', 'worker', 'pending', '2026-07-21 06:43:05');

-- --------------------------------------------------------

--
-- Table structure for table `user_memberships`
--

DROP TABLE IF EXISTS `user_memberships`;
CREATE TABLE IF NOT EXISTS `user_memberships` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `plan_id` int NOT NULL,
  `status` enum('active','expired') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `started_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_at` datetime NOT NULL,
  `notified_expiring` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `plan_id` (`plan_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_memberships`
--

INSERT INTO `user_memberships` (`id`, `user_id`, `plan_id`, `status`, `started_at`, `expires_at`, `notified_expiring`) VALUES
(1, 6, 2, 'active', '2026-07-19 14:59:37', '2026-08-18 09:14:37', 0);

-- --------------------------------------------------------

--
-- Table structure for table `warranty_claims`
--

DROP TABLE IF EXISTS `warranty_claims`;
CREATE TABLE IF NOT EXISTS `warranty_claims` (
  `id` int NOT NULL AUTO_INCREMENT,
  `booking_id` int NOT NULL,
  `customer_id` int NOT NULL,
  `worker_id` int NOT NULL,
  `issue_description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('open','resolved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `admin_note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `resolved_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `booking_id` (`booking_id`),
  KEY `customer_id` (`customer_id`),
  KEY `worker_id` (`worker_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `warranty_claims`
--

INSERT INTO `warranty_claims` (`id`, `booking_id`, `customer_id`, `worker_id`, `issue_description`, `status`, `admin_note`, `created_at`, `resolved_at`) VALUES
(1, 3, 6, 3, 'the circuit does not work again in 2 days', 'open', NULL, '2026-07-19 09:33:53', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `withdrawal_requests`
--

DROP TABLE IF EXISTS `withdrawal_requests`;
CREATE TABLE IF NOT EXISTS `withdrawal_requests` (
  `id` int NOT NULL AUTO_INCREMENT,
  `worker_id` int NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `method` enum('esewa','bank') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'esewa',
  `account_details` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('pending','approved','rejected','paid') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `admin_note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requested_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `processed_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `worker_id` (`worker_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `withdrawal_requests`
--

INSERT INTO `withdrawal_requests` (`id`, `worker_id`, `amount`, `method`, `account_details`, `status`, `admin_note`, `requested_at`, `processed_at`) VALUES
(1, 3, 400.00, 'esewa', '9823456678', 'paid', '', '2026-07-19 09:13:31', '2026-07-19 09:14:30');

-- --------------------------------------------------------

--
-- Table structure for table `workers`
--

DROP TABLE IF EXISTS `workers`;
CREATE TABLE IF NOT EXISTS `workers` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `profession` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `experience_years` tinyint UNSIGNED DEFAULT '0',
  `hourly_rate` decimal(10,2) NOT NULL DEFAULT '0.00',
  `bio` text COLLATE utf8mb4_unicode_ci,
  `service_area` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `citizenship_doc` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cv_document` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `profile_photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `verification_status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `rejection_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_available` tinyint(1) NOT NULL DEFAULT '1',
  `rating_avg` decimal(3,2) NOT NULL DEFAULT '0.00',
  `rating_count` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `workers`
--

INSERT INTO `workers` (`id`, `user_id`, `profession`, `experience_years`, `hourly_rate`, `bio`, `service_area`, `citizenship_doc`, `cv_document`, `profile_photo`, `verification_status`, `rejection_reason`, `is_available`, `rating_avg`, `rating_count`, `created_at`) VALUES
(2, 3, 'Electrician', 5, 500.00, 'I am an electrician with more than 5 years of experience .', 'Pokhara', 'uploads/documents/75829daa008b7088cfa06f7b7ea8ff97.png', NULL, 'uploads/profile/6aa54ab46de39468d844f457937ea0ef.png', 'approved', NULL, 0, 0.00, 0, '2026-07-12 13:41:28'),
(3, 5, 'Electrician', 4, 500.00, 'I am an electrician with more than 4 years of exoerience', 'Pokhara', 'uploads/documents/51f15f82db1603e92b0389ba01bbfba1.jpeg', NULL, NULL, 'approved', NULL, 1, 5.00, 1, '2026-07-18 07:29:45'),
(4, 4, 'Plumber', 10, 900.00, 'I am a plumber', 'Kathmandu', 'uploads/documents/5e7bebc12930312e48ec47a9c29ba45e.png', 'uploads/documents/b18084584ac0ebf97cbdedead1e173f1.pdf', NULL, 'approved', NULL, 1, 0.00, 0, '2026-07-21 03:44:54'),
(7, 7, 'Mechanic', 1, 400.00, 'hi', 'Pokhara', 'uploads/documents/ac260f578693f160371dac6c554ca8d6.png', 'uploads/documents/41f5a0355f63580d1aa214766b4e442c.pdf', NULL, 'approved', NULL, 1, 0.00, 0, '2026-07-21 05:25:56'),
(9, 8, 'Plumber', 1, 400.00, 'hi', '', 'uploads/documents/f48be00dad76cfa36cb8467ba62341b6.png', 'uploads/documents/88c964fd72626d476ba17dea1d60062c.pdf', NULL, 'pending', NULL, 1, 0.00, 0, '2026-07-21 06:43:12');

-- --------------------------------------------------------

--
-- Table structure for table `worker_services`
--

DROP TABLE IF EXISTS `worker_services`;
CREATE TABLE IF NOT EXISTS `worker_services` (
  `worker_id` int NOT NULL,
  `category_id` int NOT NULL,
  PRIMARY KEY (`worker_id`,`category_id`),
  KEY `category_id` (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `worker_services`
--

INSERT INTO `worker_services` (`worker_id`, `category_id`) VALUES
(2, 1),
(3, 1),
(4, 2),
(9, 2),
(7, 6);

-- --------------------------------------------------------

--
-- Table structure for table `worker_subscriptions`
--

DROP TABLE IF EXISTS `worker_subscriptions`;
CREATE TABLE IF NOT EXISTS `worker_subscriptions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `worker_id` int NOT NULL,
  `plan_id` int NOT NULL,
  `status` enum('active','expired') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `started_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_at` datetime NOT NULL,
  `notified_expiring` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `worker_id` (`worker_id`),
  KEY `plan_id` (`plan_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `worker_subscriptions`
--

INSERT INTO `worker_subscriptions` (`id`, `worker_id`, `plan_id`, `status`, `started_at`, `expires_at`, `notified_expiring`) VALUES
(1, 3, 3, 'expired', '2026-07-19 14:59:35', '2026-08-18 09:14:35', 0),
(2, 3, 3, 'active', '2026-07-19 14:59:39', '2026-08-18 09:14:39', 0);

-- --------------------------------------------------------

--
-- Table structure for table `worker_subscription_payments`
--

DROP TABLE IF EXISTS `worker_subscription_payments`;
CREATE TABLE IF NOT EXISTS `worker_subscription_payments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `worker_id` int NOT NULL,
  `plan_id` int NOT NULL,
  `transaction_uuid` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `method` enum('esewa','esewa_manual') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'esewa_manual',
  `status` enum('pending','complete','failed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `proof_reference` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `proof_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `verified_by` int DEFAULT NULL,
  `rejection_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `paid_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `transaction_uuid` (`transaction_uuid`),
  KEY `worker_id` (`worker_id`),
  KEY `plan_id` (`plan_id`),
  KEY `verified_by` (`verified_by`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `worker_subscription_payments`
--

INSERT INTO `worker_subscription_payments` (`id`, `worker_id`, `plan_id`, `transaction_uuid`, `amount`, `method`, `status`, `proof_reference`, `proof_image`, `verified_by`, `rejection_reason`, `created_at`, `paid_at`) VALUES
(1, 3, 3, 'SUB-MANUAL-20260719090941-438bf1e1', 900.00, 'esewa_manual', 'complete', '1234', NULL, 1, NULL, '2026-07-19 09:09:41', '2026-07-19 09:14:39'),
(2, 3, 3, 'SUB-MANUAL-20260719090950-564823ff', 900.00, 'esewa_manual', 'complete', '1234', NULL, 1, NULL, '2026-07-19 09:09:50', '2026-07-19 09:14:35');

-- --------------------------------------------------------

--
-- Table structure for table `worker_subscription_plans`
--

DROP TABLE IF EXISTS `worker_subscription_plans`;
CREATE TABLE IF NOT EXISTS `worker_subscription_plans` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `duration_days` int NOT NULL DEFAULT '30',
  `commission_override_percent` decimal(5,2) DEFAULT NULL,
  `perks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `worker_subscription_plans`
--

INSERT INTO `worker_subscription_plans` (`id`, `name`, `price`, `duration_days`, `commission_override_percent`, `perks`, `status`) VALUES
(1, 'Free', 0.00, 36500, NULL, 'Standard listing, 10% platform commission applies', 'active'),
(2, 'Basic', 200.00, 30, NULL, 'Higher search ranking, verified badge boost, more service listings, promotional features', 'active'),
(3, 'Premium', 900.00, 30, 0.00, 'Everything in Basic, plus 0% commission — you keep 100% of every booking', 'active');

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`worker_id`) REFERENCES `workers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_3` FOREIGN KEY (`category_id`) REFERENCES `service_categories` (`id`);

--
-- Constraints for table `job_reports`
--
ALTER TABLE `job_reports`
  ADD CONSTRAINT `job_reports_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `job_reports_ibfk_2` FOREIGN KEY (`worker_id`) REFERENCES `workers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `membership_payments`
--
ALTER TABLE `membership_payments`
  ADD CONSTRAINT `fk_mem_payments_verified_by` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `membership_payments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `membership_payments_ibfk_2` FOREIGN KEY (`plan_id`) REFERENCES `membership_plans` (`id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `otp_verifications`
--
ALTER TABLE `otp_verifications`
  ADD CONSTRAINT `otp_verifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_verified_by` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`worker_id`) REFERENCES `workers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_3` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_memberships`
--
ALTER TABLE `user_memberships`
  ADD CONSTRAINT `user_memberships_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_memberships_ibfk_2` FOREIGN KEY (`plan_id`) REFERENCES `membership_plans` (`id`);

--
-- Constraints for table `warranty_claims`
--
ALTER TABLE `warranty_claims`
  ADD CONSTRAINT `warranty_claims_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `warranty_claims_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `warranty_claims_ibfk_3` FOREIGN KEY (`worker_id`) REFERENCES `workers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `withdrawal_requests`
--
ALTER TABLE `withdrawal_requests`
  ADD CONSTRAINT `withdrawal_requests_ibfk_1` FOREIGN KEY (`worker_id`) REFERENCES `workers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `workers`
--
ALTER TABLE `workers`
  ADD CONSTRAINT `workers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `worker_services`
--
ALTER TABLE `worker_services`
  ADD CONSTRAINT `worker_services_ibfk_1` FOREIGN KEY (`worker_id`) REFERENCES `workers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `worker_services_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `service_categories` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `worker_subscriptions`
--
ALTER TABLE `worker_subscriptions`
  ADD CONSTRAINT `worker_subscriptions_ibfk_1` FOREIGN KEY (`worker_id`) REFERENCES `workers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `worker_subscriptions_ibfk_2` FOREIGN KEY (`plan_id`) REFERENCES `worker_subscription_plans` (`id`);

--
-- Constraints for table `worker_subscription_payments`
--
ALTER TABLE `worker_subscription_payments`
  ADD CONSTRAINT `worker_subscription_payments_ibfk_1` FOREIGN KEY (`worker_id`) REFERENCES `workers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `worker_subscription_payments_ibfk_2` FOREIGN KEY (`plan_id`) REFERENCES `worker_subscription_plans` (`id`),
  ADD CONSTRAINT `worker_subscription_payments_ibfk_3` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
