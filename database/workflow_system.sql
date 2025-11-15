-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 15, 2025 at 03:53 AM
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
-- Database: `workflow_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_trail`
--

CREATE TABLE `audit_trail` (
  `id` int(11) NOT NULL,
  `request_id` int(11) DEFAULT NULL,
  `request_type` varchar(255) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(255) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `timestamp` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_trail`
--

INSERT INTO `audit_trail` (`id`, `request_id`, `request_type`, `user_id`, `action`, `comment`, `timestamp`) VALUES
(1, NULL, NULL, 1, 'login', 'User logged in', '2025-09-16 23:50:05'),
(2, NULL, NULL, 1, 'logout', 'User logged out', '2025-09-17 00:49:14'),
(3, NULL, NULL, 6, 'login', 'User logged in', '2025-09-17 00:49:40'),
(4, NULL, NULL, 6, 'logout', 'User logged out', '2025-09-17 00:55:05'),
(5, NULL, NULL, 3, 'login', 'User logged in', '2025-09-17 00:55:17'),
(6, NULL, NULL, 3, 'logout', 'User logged out', '2025-09-17 01:01:38'),
(7, NULL, NULL, 1, 'login', 'User logged in', '2025-09-17 01:01:50'),
(8, NULL, NULL, 1, 'logout', 'User logged out', '2025-09-17 01:02:24'),
(9, NULL, NULL, 6, 'login', 'User logged in', '2025-09-17 01:02:35'),
(10, NULL, NULL, 6, 'logout', 'User logged out', '2025-09-17 01:08:22'),
(11, NULL, NULL, 1, 'login', 'User logged in', '2025-09-17 01:08:38'),
(12, NULL, NULL, 1, 'logout', 'User logged out', '2025-09-17 01:08:54'),
(13, NULL, NULL, 3, 'login', 'User logged in', '2025-09-17 01:09:13'),
(14, NULL, NULL, 3, 'logout', 'User logged out', '2025-09-17 01:09:49'),
(15, NULL, NULL, 6, 'login', 'User logged in', '2025-09-17 01:10:02'),
(16, 1, 'travel', 6, 'submitted', 'Travel request submitted', '2025-09-17 01:16:20'),
(17, NULL, NULL, 6, 'logout', 'User logged out', '2025-09-17 01:17:58'),
(18, NULL, NULL, 3, 'login', 'User logged in', '2025-09-17 01:18:09'),
(19, NULL, NULL, 3, 'logout', 'User logged out', '2025-09-17 01:18:58'),
(20, NULL, NULL, 1, 'login', 'User logged in', '2025-09-17 10:17:24'),
(21, NULL, NULL, 1, 'logout', 'User logged out', '2025-09-17 10:22:08'),
(22, NULL, NULL, 2, 'login', 'User logged in', '2025-09-17 10:22:22'),
(23, NULL, NULL, 2, 'logout', 'User logged out', '2025-09-17 10:23:21'),
(24, NULL, NULL, 4, 'login', 'User logged in', '2025-09-17 10:23:49'),
(25, NULL, NULL, 4, 'logout', 'User logged out', '2025-09-17 10:25:22'),
(26, NULL, NULL, 5, 'login', 'User logged in', '2025-09-17 10:28:10'),
(27, NULL, NULL, 5, 'logout', 'User logged out', '2025-09-17 10:28:37'),
(28, NULL, NULL, 1, 'login', 'User logged in', '2025-10-26 10:43:19'),
(29, NULL, NULL, 1, 'logout', 'User logged out', '2025-10-26 10:59:53'),
(30, NULL, NULL, 6, 'login', 'User logged in', '2025-10-26 11:00:13'),
(31, NULL, NULL, 6, 'logout', 'User logged out', '2025-10-26 11:00:43'),
(32, NULL, NULL, 1, 'login', 'User logged in', '2025-10-26 11:00:56'),
(33, NULL, NULL, 1, 'logout', 'User logged out', '2025-10-26 11:06:39'),
(34, NULL, NULL, 2, 'login', 'User logged in', '2025-10-26 11:06:54'),
(35, NULL, NULL, 2, 'logout', 'User logged out', '2025-10-26 11:11:07'),
(36, NULL, NULL, 3, 'login', 'User logged in', '2025-10-26 11:11:20'),
(37, NULL, NULL, 3, 'logout', 'User logged out', '2025-10-26 11:15:20'),
(38, NULL, NULL, 4, 'login', 'User logged in', '2025-10-26 11:15:36'),
(39, NULL, NULL, 4, 'logout', 'User logged out', '2025-10-26 11:18:57'),
(40, NULL, NULL, 5, 'login', 'User logged in', '2025-10-26 11:19:42'),
(41, NULL, NULL, 5, 'logout', 'User logged out', '2025-10-26 11:22:08'),
(42, NULL, NULL, 6, 'login', 'User logged in', '2025-10-26 11:23:05'),
(43, 1, 'staff', 6, 'submitted', 'Staff request submitted', '2025-10-26 11:33:15'),
(44, 2, 'contractor', 6, 'submitted', 'Contractor request submitted', '2025-10-26 11:35:55'),
(45, NULL, NULL, 6, 'logout', 'User logged out', '2025-10-26 11:39:01'),
(46, NULL, NULL, 6, 'login', 'User logged in', '2025-10-26 11:39:18'),
(47, NULL, NULL, 6, 'logout', 'User logged out', '2025-10-26 11:40:03'),
(48, NULL, NULL, 6, 'login', 'User logged in', '2025-10-26 11:40:14'),
(49, NULL, NULL, 1, 'login', 'User logged in', '2025-10-30 17:46:52'),
(50, NULL, NULL, 1, 'logout', 'User logged out', '2025-10-30 19:55:30'),
(51, NULL, NULL, 1, 'login', 'User logged in', '2025-11-07 21:06:29'),
(52, NULL, NULL, 3, 'login', 'User logged in', '2025-11-07 21:28:42'),
(53, NULL, NULL, 1, 'logout', 'User logged out', '2025-11-08 14:48:40'),
(54, NULL, NULL, 1, 'login', 'User logged in', '2025-11-09 14:00:41'),
(55, NULL, NULL, 3, 'login', 'User logged in', '2025-11-09 14:01:25'),
(56, NULL, NULL, 1, 'login', 'User logged in', '2025-11-10 00:13:46'),
(57, NULL, NULL, 1, 'logout', 'User logged out', '2025-11-10 00:38:28'),
(58, NULL, NULL, 1, 'login', 'User logged in', '2025-11-13 14:33:42'),
(59, NULL, NULL, 3, 'login', 'User logged in', '2025-11-13 15:01:03'),
(60, 1, 'travel', 1, 'approved', '', '2025-11-13 20:34:12'),
(61, 1, 'travel', 1, 'approved', '', '2025-11-13 21:50:38'),
(62, 1, 'travel', 1, 'approved', 'Alright, let see', '2025-11-13 22:25:59'),
(63, 2, 'contractor', 3, 'rejected', 'Too much budget', '2025-11-13 22:26:48'),
(64, NULL, NULL, 3, 'logout', 'User logged out', '2025-11-13 22:44:19'),
(65, NULL, NULL, 4, 'login', 'User logged in', '2025-11-13 22:44:35'),
(66, 1, 'travel', 1, 'approved', 'Good one', '2025-11-14 16:00:02'),
(67, 1, 'travel', 1, 'voucher_created', 'Payment voucher PV20250001 created', '2025-11-14 16:00:51'),
(68, 1, 'staff', 1, 'approved', '', '2025-11-14 16:01:28'),
(69, 1, 'staff', 4, 'approved', 'Okay', '2025-11-14 16:02:18'),
(70, 1, 'staff', 1, 'voucher_created', 'Payment voucher PV202511140416570001 created', '2025-11-14 16:16:57'),
(71, 1, 'travel', 1, 'queried', 'Too ambiguous', '2025-11-14 16:22:42'),
(72, 1, 'staff', 1, 'confirmed', 'Good one', '2025-11-14 16:23:03'),
(73, NULL, NULL, 4, 'logout', 'User logged out', '2025-11-15 03:47:09'),
(74, NULL, NULL, 5, 'login', 'User logged in', '2025-11-15 03:47:22'),
(75, NULL, NULL, 5, 'logout', 'User logged out', '2025-11-15 03:47:53'),
(76, NULL, NULL, 6, 'login', 'User logged in', '2025-11-15 03:48:01'),
(77, NULL, NULL, 6, 'logout', 'User logged out', '2025-11-15 03:51:10'),
(78, NULL, NULL, 8, 'login', 'User logged in', '2025-11-15 03:51:41'),
(79, NULL, NULL, 8, 'logout', 'User logged out', '2025-11-15 03:52:02');

-- --------------------------------------------------------

--
-- Table structure for table `erf_forms`
--

CREATE TABLE `erf_forms` (
  `id` int(11) NOT NULL,
  `department` varchar(255) DEFAULT NULL,
  `name_of_beneficiary` varchar(255) DEFAULT NULL,
  `name_of_bank` varchar(255) DEFAULT NULL,
  `account_number` varchar(255) DEFAULT NULL,
  `sort_code_number` varchar(255) DEFAULT NULL,
  `telephone_number` varchar(255) DEFAULT NULL,
  `email_address` varchar(255) DEFAULT NULL,
  `purpose` text DEFAULT NULL,
  `amount_in_naira` decimal(10,2) DEFAULT NULL,
  `amount_in_word` varchar(255) DEFAULT NULL,
  `signature_of_hod_unit` varchar(255) DEFAULT NULL,
  `approved_not_approved` varchar(255) DEFAULT 'pending',
  `rector_comment` text DEFAULT NULL,
  `rector_signature` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `erf_forms`
--

INSERT INTO `erf_forms` (`id`, `department`, `name_of_beneficiary`, `name_of_bank`, `account_number`, `sort_code_number`, `telephone_number`, `email_address`, `purpose`, `amount_in_naira`, `amount_in_word`, `signature_of_hod_unit`, `approved_not_approved`, `rector_comment`, `rector_signature`, `created_at`) VALUES
(1, 'Computer Science', 'John Doe', 'Opay', '8148355580', '0000000', '08148355580', 'staff1@fptb.edu.ng', 'Transport to Seminar on Artificial Intelligence', 300000.00, '₦300,000.00', NULL, 'pending', NULL, NULL, '2025-09-17 01:16:20'),
(2, 'Computer Science', 'Ibrahim Lukman', 'Ibrahim Lukman', '0003794565', '0000000', '08148355580', 'lukman@fptb.edu', 'Just testing this out', 200000.00, '₦200,000.00', NULL, 'pending', NULL, NULL, '2025-10-26 11:33:15'),
(3, 'Computer Science', 'Ibrahim Lukman', 'Ibrahim Lukman', '8148355580', '0000000', '08148355580', 'staff1@institution.edu', 'Testing out the Contractor Request', 10000000.00, '₦10,000,000.00', NULL, 'pending', NULL, NULL, '2025-10-26 11:35:55');

-- --------------------------------------------------------

--
-- Table structure for table `grant_received`
--

CREATE TABLE `grant_received` (
  `id` int(11) NOT NULL,
  `bursar_admin_id` int(11) DEFAULT NULL,
  `organization` varchar(255) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `date_received` date NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `grant_received`
--

INSERT INTO `grant_received` (`id`, `bursar_admin_id`, `organization`, `amount`, `date_received`, `description`, `created_at`) VALUES
(1, 1, 'TETFund', 1000000.00, '2025-11-14', 'IT furnish', '2025-11-14 16:41:41');

-- --------------------------------------------------------

--
-- Table structure for table `igr`
--

CREATE TABLE `igr` (
  `id` int(11) NOT NULL,
  `bursar_admin_id` int(11) DEFAULT NULL,
  `date_recorded` date NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `source` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `igr`
--

INSERT INTO `igr` (`id`, `bursar_admin_id`, `date_recorded`, `amount`, `source`, `description`, `created_at`) VALUES
(1, 1, '2025-11-14', 500000.00, 'School fees', 'Todays revenue', '2025-11-14 23:34:37');

-- --------------------------------------------------------

--
-- Table structure for table `lta_forms`
--

CREATE TABLE `lta_forms` (
  `id` int(11) NOT NULL,
  `issued_to` varchar(255) DEFAULT NULL,
  `rank_position` varchar(255) DEFAULT NULL,
  `department` varchar(255) DEFAULT NULL,
  `grade_level` varchar(255) DEFAULT NULL,
  `travel_from` varchar(255) DEFAULT NULL,
  `travel_to` varchar(255) DEFAULT NULL,
  `date_of_travel` date DEFAULT NULL,
  `date_of_return` date DEFAULT NULL,
  `purpose_of_travel` text DEFAULT NULL,
  `contact_address` text DEFAULT NULL,
  `mode_of_travel` varchar(255) DEFAULT NULL,
  `touring_advance_required` decimal(10,2) DEFAULT 0.00,
  `touring_advance_approved` decimal(10,2) DEFAULT 0.00,
  `approved_by_hod` varchar(255) DEFAULT NULL,
  `signature_of_bursar` varchar(255) DEFAULT NULL,
  `date_of_approval` date DEFAULT NULL,
  `vote_of_charge_head` varchar(255) DEFAULT NULL,
  `sub_head` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `lta_forms`
--

INSERT INTO `lta_forms` (`id`, `issued_to`, `rank_position`, `department`, `grade_level`, `travel_from`, `travel_to`, `date_of_travel`, `date_of_return`, `purpose_of_travel`, `contact_address`, `mode_of_travel`, `touring_advance_required`, `touring_advance_approved`, `approved_by_hod`, `signature_of_bursar`, `date_of_approval`, `vote_of_charge_head`, `sub_head`, `created_at`) VALUES
(1, 'John Doe', 'Lecturer', 'Computer Science', '1', 'Bauchi', 'FCT', '2025-09-20', '2025-09-23', 'Seminar on Artificial Intelligence', 'Zone 6, Plot 4 Juba St, Wuse, Abuja 904101, Federal Capital Territory', 'Public Transport', 300000.00, 0.00, NULL, NULL, NULL, '12', '6', '2025-09-17 01:16:20');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `sender_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` enum('success','error','warning','info','primary') DEFAULT 'info',
  `related_id` int(11) DEFAULT NULL,
  `related_type` varchar(50) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_vouchers`
--

CREATE TABLE `payment_vouchers` (
  `id` int(11) NOT NULL,
  `request_id` int(11) DEFAULT NULL,
  `request_type` varchar(255) DEFAULT NULL,
  `voucher_number` varchar(255) DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `status` varchar(255) DEFAULT 'pending_audit',
  `auditor_comment` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment_vouchers`
--

INSERT INTO `payment_vouchers` (`id`, `request_id`, `request_type`, `voucher_number`, `amount`, `created_by`, `status`, `auditor_comment`, `created_at`, `updated_at`) VALUES
(1, 1, 'travel', 'PV20250001', 300000.00, 1, 'queried', 'Too ambiguous', '2025-11-14 16:00:51', '2025-11-14 16:22:42'),
(5, 1, 'staff', 'PV202511140416570001', 200000.00, 1, 'confirmed', 'Good one', '2025-11-14 16:16:57', '2025-11-14 16:23:03');

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `id` int(11) NOT NULL,
  `permission_name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `permissions`
--

INSERT INTO `permissions` (`id`, `permission_name`, `description`, `created_at`) VALUES
(1, 'create_admin', 'Can create admin users', '2025-09-16 23:37:22'),
(2, 'create_rector', 'Can create rector users', '2025-09-16 23:37:22'),
(3, 'create_bursar_admin', 'Can create bursar admin users', '2025-09-16 23:37:22'),
(4, 'create_bursar_staff', 'Can create bursar staff users', '2025-09-16 23:37:22'),
(5, 'create_auditor_admin', 'Can create auditor admin users', '2025-09-16 23:37:22'),
(6, 'create_auditor_staff', 'Can create auditor staff users', '2025-09-16 23:37:22'),
(7, 'create_staff', 'Can create staff users', '2025-09-16 23:37:22'),
(8, 'approve_rector', 'Can approve requests at rector level', '2025-09-16 23:37:22'),
(9, 'approve_bursar', 'Can approve requests at bursar level', '2025-09-16 23:37:22'),
(10, 'confirm_audit', 'Can confirm or query payment vouchers', '2025-09-16 23:37:22'),
(11, 'view_grant', 'Can view grant received records', '2025-09-16 23:37:22'),
(12, 'create_grant', 'Can create grant received records', '2025-09-16 23:37:22'),
(13, 'view_igr', 'Can view IGR records', '2025-09-16 23:37:22'),
(14, 'create_igr', 'Can create IGR records', '2025-09-16 23:37:22'),
(15, 'submit_travel_request', 'Can submit travel requests', '2025-09-16 23:37:22'),
(16, 'submit_staff_request', 'Can submit staff requests', '2025-09-16 23:37:22'),
(17, 'submit_contractor_request', 'Can submit contractor requests', '2025-09-16 23:37:22'),
(18, 'send_payment_voucher', 'Can send payment vouchers to auditor', '2025-09-16 23:37:22');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `role_name` varchar(255) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `role_name`, `created_at`) VALUES
(1, 'super_admin', '2025-09-16 23:37:22'),
(2, 'admin', '2025-09-16 23:37:22'),
(3, 'rector', '2025-09-16 23:37:22'),
(4, 'bursar_admin', '2025-09-16 23:37:22'),
(5, 'bursar_staff', '2025-09-16 23:37:22'),
(6, 'auditor_admin', '2025-09-16 23:37:22'),
(7, 'auditor_staff', '2025-09-16 23:37:22'),
(8, 'staff', '2025-09-16 23:37:22');

-- --------------------------------------------------------

--
-- Table structure for table `role_permissions`
--

CREATE TABLE `role_permissions` (
  `role_id` int(11) NOT NULL,
  `permission_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `role_permissions`
--

INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(1, 1),
(1, 2),
(1, 3),
(1, 4),
(1, 5),
(1, 6),
(1, 7),
(1, 8),
(1, 9),
(1, 10),
(1, 11),
(1, 12),
(1, 13),
(1, 14),
(1, 15),
(1, 16),
(1, 17),
(1, 18),
(2, 3),
(2, 5),
(2, 7),
(3, 8),
(3, 11),
(3, 13),
(4, 4),
(4, 9),
(4, 11),
(4, 12),
(4, 13),
(4, 14),
(4, 18),
(5, 18),
(6, 6),
(6, 10),
(7, 10),
(8, 15),
(8, 16),
(8, 17);

-- --------------------------------------------------------

--
-- Table structure for table `staff_contractor_requests`
--

CREATE TABLE `staff_contractor_requests` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `erf_form_id` int(11) DEFAULT NULL,
  `request_type` varchar(255) NOT NULL,
  `status` varchar(255) DEFAULT 'pending_rector_approval',
  `rector_approved_at` datetime DEFAULT NULL,
  `rector_comment` text DEFAULT NULL,
  `bursar_approved_at` datetime DEFAULT NULL,
  `bursar_comment` text DEFAULT NULL,
  `auditor_confirmed_at` datetime DEFAULT NULL,
  `auditor_comment` text DEFAULT NULL,
  `payment_approved_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `staff_contractor_requests`
--

INSERT INTO `staff_contractor_requests` (`id`, `user_id`, `erf_form_id`, `request_type`, `status`, `rector_approved_at`, `rector_comment`, `bursar_approved_at`, `bursar_comment`, `auditor_confirmed_at`, `auditor_comment`, `payment_approved_at`, `created_at`, `updated_at`) VALUES
(1, 6, 2, 'staff', 'payment_approved', '2025-11-14 16:01:28', '', '2025-11-14 16:02:18', 'Okay', '2025-11-14 16:23:03', 'Good one', NULL, '2025-10-26 11:33:15', '2025-11-14 16:23:03'),
(2, 6, 3, 'contractor', 'rejected', NULL, 'Too much budget', NULL, NULL, NULL, NULL, NULL, '2025-10-26 11:35:55', '2025-11-13 22:26:48');

-- --------------------------------------------------------

--
-- Table structure for table `travel_requests`
--

CREATE TABLE `travel_requests` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `lta_form_id` int(11) DEFAULT NULL,
  `erf_form_id` int(11) DEFAULT NULL,
  `status` varchar(255) DEFAULT 'pending_rector_approval',
  `rector_approved_at` datetime DEFAULT NULL,
  `rector_comment` text DEFAULT NULL,
  `bursar_approved_at` datetime DEFAULT NULL,
  `bursar_comment` text DEFAULT NULL,
  `auditor_confirmed_at` datetime DEFAULT NULL,
  `auditor_comment` text DEFAULT NULL,
  `payment_approved_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `travel_requests`
--

INSERT INTO `travel_requests` (`id`, `user_id`, `lta_form_id`, `erf_form_id`, `status`, `rector_approved_at`, `rector_comment`, `bursar_approved_at`, `bursar_comment`, `auditor_confirmed_at`, `auditor_comment`, `payment_approved_at`, `created_at`, `updated_at`) VALUES
(1, 6, 1, 1, 'pending_audit', '2025-11-13 22:25:59', 'Alright, let see', '2025-11-14 16:00:02', 'Good one', NULL, NULL, NULL, '2025-09-17 01:16:20', '2025-11-14 16:00:51');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `full_name` varchar(255) DEFAULT NULL,
  `department` varchar(255) DEFAULT NULL,
  `role_id` int(11) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `email`, `full_name`, `department`, `role_id`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'superadmin', '$2y$10$VnlO99finjZOcZZEEM0MFeXad3hZb2tpVWLyL4CH7iinkSURsk.E2', 'superadmin@fptb.edu', 'Super Administrator', '', 1, 1, '2025-09-16 23:37:22', '2025-10-30 17:50:23'),
(2, 'admin1', '$2y$10$VnlO99finjZOcZZEEM0MFeXad3hZb2tpVWLyL4CH7iinkSURsk.E2', 'admin1@institution.edu', 'Admin User', 'Administration', 2, 1, '2025-09-16 23:37:22', '2025-09-16 23:52:16'),
(3, 'rector1', '$2y$10$VnlO99finjZOcZZEEM0MFeXad3hZb2tpVWLyL4CH7iinkSURsk.E2', 'rector@institution.edu', 'Rector', 'Management', 3, 1, '2025-09-16 23:37:22', '2025-09-16 23:52:22'),
(4, 'bursar1', '$2y$10$VnlO99finjZOcZZEEM0MFeXad3hZb2tpVWLyL4CH7iinkSURsk.E2', 'bursar@institution.edu', 'Bursar Admin', 'Bursary', 4, 1, '2025-09-16 23:37:22', '2025-09-16 23:52:28'),
(5, 'auditor1', '$2y$10$VnlO99finjZOcZZEEM0MFeXad3hZb2tpVWLyL4CH7iinkSURsk.E2', 'auditor@institution.edu', 'Auditor Admin', 'Audit', 6, 1, '2025-09-16 23:37:22', '2025-09-16 23:52:34'),
(6, 'staff1', '$2y$10$VnlO99finjZOcZZEEM0MFeXad3hZb2tpVWLyL4CH7iinkSURsk.E2', 'staff1@institution.edu', 'John Doe', 'Computer Science', 8, 1, '2025-09-16 23:37:22', '2025-09-16 23:52:39'),
(7, 'ade', '$2y$10$BdBhXEJnrjHSNY0OG7jmDuVG3wXUb6TfmtsGH9ijn3xC7zO8rCTKO', 'ade@gmail.com', 'Ade Wumi', 'Computer Science', 5, 1, '2025-11-15 02:04:11', '2025-11-15 02:04:11'),
(8, 'ola', '$2y$10$8vbxBdOjm5/OnwXlVl41I.kffBEgXIMlOz0BpguoeU71u9HyqAb0C', 'ola@gmail.com', 'Ola Dele', 'Audit Unit', 7, 1, '2025-11-15 02:06:19', '2025-11-15 02:06:19'),
(9, 'test', '$2y$10$af1x20iAQnQjD/bJ6DJCCezNnsoLUwWvgRpMaK3jVbnn7SkdElZGe', 'test@example.com', 'Test User', 'Computer Science', 8, 1, '2025-11-15 02:07:16', '2025-11-15 03:44:31');

-- --------------------------------------------------------

--
-- Table structure for table `user_preferences`
--

CREATE TABLE `user_preferences` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `email_notifications` tinyint(1) NOT NULL DEFAULT 1,
  `sms_notifications` tinyint(1) NOT NULL DEFAULT 0,
  `push_notifications` tinyint(1) NOT NULL DEFAULT 1,
  `profile_visibility` enum('private','department','public') NOT NULL DEFAULT 'private',
  `show_email` tinyint(1) NOT NULL DEFAULT 0,
  `show_department` tinyint(1) NOT NULL DEFAULT 1,
  `two_factor_auth` tinyint(1) NOT NULL DEFAULT 0,
  `session_timeout` int(11) NOT NULL DEFAULT 30,
  `login_alerts` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_preferences`
--

INSERT INTO `user_preferences` (`id`, `user_id`, `email_notifications`, `sms_notifications`, `push_notifications`, `profile_visibility`, `show_email`, `show_department`, `two_factor_auth`, `session_timeout`, `login_alerts`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 0, 1, 'public', 0, 1, 0, 30, 1, '2025-10-30 19:14:48', '2025-10-30 19:33:41');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_trail`
--
ALTER TABLE `audit_trail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `erf_forms`
--
ALTER TABLE `erf_forms`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `grant_received`
--
ALTER TABLE `grant_received`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bursar_admin_id` (`bursar_admin_id`);

--
-- Indexes for table `igr`
--
ALTER TABLE `igr`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bursar_admin_id` (`bursar_admin_id`);

--
-- Indexes for table `lta_forms`
--
ALTER TABLE `lta_forms`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `sender_id` (`sender_id`);

--
-- Indexes for table `payment_vouchers`
--
ALTER TABLE `payment_vouchers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `voucher_number` (`voucher_number`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `permission_name` (`permission_name`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `role_name` (`role_name`);

--
-- Indexes for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD PRIMARY KEY (`role_id`,`permission_id`),
  ADD KEY `permission_id` (`permission_id`);

--
-- Indexes for table `staff_contractor_requests`
--
ALTER TABLE `staff_contractor_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `erf_form_id` (`erf_form_id`);

--
-- Indexes for table `travel_requests`
--
ALTER TABLE `travel_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `lta_form_id` (`lta_form_id`),
  ADD KEY `erf_form_id` (`erf_form_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `role_id` (`role_id`);

--
-- Indexes for table `user_preferences`
--
ALTER TABLE `user_preferences`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_unique_pref` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_trail`
--
ALTER TABLE `audit_trail`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=80;

--
-- AUTO_INCREMENT for table `erf_forms`
--
ALTER TABLE `erf_forms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `grant_received`
--
ALTER TABLE `grant_received`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `igr`
--
ALTER TABLE `igr`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `lta_forms`
--
ALTER TABLE `lta_forms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment_vouchers`
--
ALTER TABLE `payment_vouchers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `staff_contractor_requests`
--
ALTER TABLE `staff_contractor_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `travel_requests`
--
ALTER TABLE `travel_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `user_preferences`
--
ALTER TABLE `user_preferences`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_trail`
--
ALTER TABLE `audit_trail`
  ADD CONSTRAINT `audit_trail_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `grant_received`
--
ALTER TABLE `grant_received`
  ADD CONSTRAINT `grant_received_ibfk_1` FOREIGN KEY (`bursar_admin_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `igr`
--
ALTER TABLE `igr`
  ADD CONSTRAINT `igr_ibfk_1` FOREIGN KEY (`bursar_admin_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `payment_vouchers`
--
ALTER TABLE `payment_vouchers`
  ADD CONSTRAINT `payment_vouchers_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD CONSTRAINT `role_permissions_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `role_permissions_ibfk_2` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `staff_contractor_requests`
--
ALTER TABLE `staff_contractor_requests`
  ADD CONSTRAINT `staff_contractor_requests_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `staff_contractor_requests_ibfk_2` FOREIGN KEY (`erf_form_id`) REFERENCES `erf_forms` (`id`);

--
-- Constraints for table `travel_requests`
--
ALTER TABLE `travel_requests`
  ADD CONSTRAINT `travel_requests_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `travel_requests_ibfk_2` FOREIGN KEY (`lta_form_id`) REFERENCES `lta_forms` (`id`),
  ADD CONSTRAINT `travel_requests_ibfk_3` FOREIGN KEY (`erf_form_id`) REFERENCES `erf_forms` (`id`);

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`);

--
-- Constraints for table `user_preferences`
--
ALTER TABLE `user_preferences`
  ADD CONSTRAINT `fk_user_pref_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
