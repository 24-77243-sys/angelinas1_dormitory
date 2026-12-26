-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 26, 2026 at 07:37 AM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `angelinas_test_7412f2b515d9`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_two_factor`
--

CREATE TABLE `admin_two_factor` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `secret_ciphertext` varbinary(512) DEFAULT NULL,
  `pending_secret_ciphertext` varbinary(512) DEFAULT NULL,
  `enabled_at` datetime DEFAULT NULL,
  `last_otp_counter` bigint(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `admin_two_factor_recovery`
--

CREATE TABLE `admin_two_factor_recovery` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `code_hash` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `used_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `expires_on` date DEFAULT NULL,
  `active` tinyint(4) DEFAULT 1,
  `created_by` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `announcements`
--

INSERT INTO `announcements` (`id`, `title`, `message`, `expires_on`, `active`, `created_by`, `created_at`) VALUES
(1, 'Water schedule', 'Water service resumes at 5 PM.', NULL, 1, 1, '2026-11-22 18:04:26');

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `record_type` varchar(80) DEFAULT NULL,
  `record_id` int(10) UNSIGNED DEFAULT NULL,
  `details` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `record_type`, `record_id`, `details`, `created_at`) VALUES
(1, NULL, 'System initialized', NULL, NULL, 'Initial rooms and clearly labeled demonstration tenant created.', '2026-11-22 18:03:50'),
(2, 1, 'Logged in', '', NULL, '', '2026-11-22 18:03:51'),
(3, 1, 'Changed own password', '', NULL, '', '2026-11-22 18:03:52'),
(4, 1, 'Logged in', '', NULL, '', '2026-11-22 18:03:53'),
(5, 1, 'Enabled administrator two-factor authentication', '', NULL, '', '2026-11-22 18:03:56'),
(6, 1, 'Completed administrator two-factor sign-in', '', NULL, '', '2026-11-22 18:04:00'),
(7, 1, 'Completed administrator two-factor sign-in', '', NULL, '', '2026-11-22 18:04:02'),
(8, 1, 'Disabled administrator two-factor authentication', '', NULL, '', '2026-11-22 18:04:18'),
(9, 1, 'Logged in', '', NULL, '', '2026-11-22 18:04:19'),
(10, 1, 'Created staff account', 'users', 4, '', '2026-11-22 18:04:19'),
(11, 2, 'Logged in', '', NULL, '', '2026-11-22 18:04:20'),
(12, 1, 'Updated account email', 'users', 2, '', '2026-11-22 18:04:20'),
(13, 1, 'Created admin account', 'users', 5, '', '2026-11-22 18:04:20'),
(14, 5, 'Logged in', '', NULL, '', '2026-11-22 18:04:20'),
(15, 5, 'Changed own password', '', NULL, '', '2026-11-22 18:04:21'),
(16, 4, 'Logged in', '', NULL, '', '2026-11-22 18:04:22'),
(17, 4, 'Changed own password', '', NULL, '', '2026-11-22 18:04:22'),
(18, NULL, 'New website inquiry', 'public_contact', NULL, '{\"name\":\"Website Visitor\",\"email\":\"visitor@example.com\",\"message\":\"A question about room availability.\"}', '2026-11-22 18:04:22'),
(19, 1, 'Recorded payment and generated receipt', 'payments', 1, '', '2026-11-22 18:04:23'),
(20, NULL, 'Overdue statement reminder', 'billing', 1, 'Your statement for 2026-11 has an outstanding balance of ₱1,100.00. Due date: 2020-01-01. Open your statement or Make a payment to review the prepared amount and payment instructions. Pending submissions are awaiting verification and do not reduce this balance.', '2026-11-22 18:04:23'),
(21, 1, 'Prepared due-date reminders', '', NULL, '', '2026-11-22 18:04:23'),
(22, 1, 'Prepared due-date reminders', '', NULL, '', '2026-11-22 18:04:23'),
(23, 1, 'Locked monthly room utility allocation', 'settings', NULL, '2026-12; occupancy as of 2026-11-23; equal shares with remainder in tenant ID order.', '2026-11-22 18:04:23'),
(24, 1, 'Created billing statement', 'billing', 2, 'Previous balance ₱1,100.00', '2026-11-22 18:04:23'),
(25, 1, 'Recorded payment and generated receipt', 'payments', 2, '', '2026-11-22 18:04:24'),
(26, 1, 'Recorded payment and generated receipt', 'payments', 3, '', '2026-11-22 18:04:24'),
(27, 1, 'Adjusted billing statement', 'billing', 2, 'Courtesy discount', '2026-11-22 18:04:24'),
(28, 1, 'Recorded payment and generated receipt', 'payments', 4, '', '2026-11-22 18:04:24'),
(29, 2, 'Logged in', '', NULL, '', '2026-11-22 18:04:24'),
(30, 2, 'Changed own password', '', NULL, '', '2026-11-22 18:04:25'),
(31, 3, 'Logged in', '', NULL, '', '2026-11-22 18:04:25'),
(32, 3, 'Changed own password', '', NULL, '', '2026-11-22 18:04:26'),
(33, 3, 'Submitted maintenance request', 'maintenance_requests', 1, '', '2026-11-22 18:04:26'),
(34, 1, 'Updated maintenance request', 'maintenance_requests', 1, 'resolved - Tap replaced.', '2026-11-22 18:04:26'),
(35, 1, 'Published dormitory announcement', 'announcements', 1, '', '2026-11-22 18:04:26'),
(36, 1, 'Recorded operating expense', 'expenses', 1, '', '2026-11-22 18:04:27'),
(37, 1, 'Exported financial report', 'reports', NULL, 'expenses 2026-11-01 to 2026-11-30', '2026-11-22 18:04:27'),
(38, 1, 'Recorded occupancy count', 'occupancy_scans', 1, '', '2026-11-22 18:04:27'),
(39, 1, 'Recorded move-out; history retained', 'tenants', 1, '', '2026-11-22 18:04:27'),
(40, 1, 'Settled security deposit', 'deposits', 1, '500 cleaning deduction', '2026-11-22 18:04:27'),
(41, 1, 'Registered tenant, created individual account, and assigned bed', 'tenants', 2, '', '2026-11-22 18:04:28');

-- --------------------------------------------------------

--
-- Table structure for table `bed_spaces`
--

CREATE TABLE `bed_spaces` (
  `id` int(10) UNSIGNED NOT NULL,
  `room_id` int(10) UNSIGNED NOT NULL,
  `label` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bed_spaces`
--

INSERT INTO `bed_spaces` (`id`, `room_id`, `label`) VALUES
(1, 1, 'Bed 1'),
(2, 1, 'Bed 2'),
(3, 1, 'Bed 3'),
(4, 1, 'Bed 4'),
(5, 2, 'Bed 1'),
(6, 2, 'Bed 2'),
(7, 2, 'Bed 3'),
(8, 2, 'Bed 4'),
(9, 2, 'Bed 5'),
(10, 2, 'Bed 6'),
(11, 3, 'Bed 1'),
(12, 3, 'Bed 2'),
(13, 3, 'Bed 3'),
(14, 3, 'Bed 4'),
(15, 4, 'Bed 1'),
(16, 4, 'Bed 2');

-- --------------------------------------------------------

--
-- Table structure for table `billing`
--

CREATE TABLE `billing` (
  `id` int(10) UNSIGNED NOT NULL,
  `tenant_id` int(10) UNSIGNED NOT NULL,
  `assignment_id` int(10) UNSIGNED NOT NULL,
  `period` char(7) NOT NULL,
  `cutoff` date NOT NULL,
  `due_date` date NOT NULL,
  `rent` bigint(20) NOT NULL CHECK (`rent` >= 0),
  `electricity` bigint(20) NOT NULL CHECK (`electricity` >= 0),
  `water` bigint(20) NOT NULL CHECK (`water` >= 0),
  `previous_balance` bigint(20) NOT NULL DEFAULT 0 CHECK (`previous_balance` >= 0),
  `total_due` bigint(20) NOT NULL CHECK (`total_due` >= 0),
  `carried_to` int(10) UNSIGNED DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `billing`
--

INSERT INTO `billing` (`id`, `tenant_id`, `assignment_id`, `period`, `cutoff`, `due_date`, `rent`, `electricity`, `water`, `previous_balance`, `total_due`, `carried_to`, `created_by`, `created_at`) VALUES
(1, 1, 1, '2026-11', '2026-11-15', '2020-01-01', 500000, 80000, 30000, 0, 610000, 2, 1, '2026-11-22 18:03:50'),
(2, 1, 1, '2026-12', '2026-12-15', '2026-12-28', 500000, 85000, 22000, 110000, 717000, NULL, 1, '2026-11-22 18:04:23');

-- --------------------------------------------------------

--
-- Table structure for table `billing_adjustments`
--

CREATE TABLE `billing_adjustments` (
  `id` int(10) UNSIGNED NOT NULL,
  `billing_id` int(10) UNSIGNED NOT NULL,
  `type` enum('discount','adjustment') NOT NULL,
  `amount` bigint(20) NOT NULL,
  `reason` text NOT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `billing_adjustments`
--

INSERT INTO `billing_adjustments` (`id`, `billing_id`, `type`, `amount`, `reason`, `created_by`, `created_at`) VALUES
(1, 2, 'discount', 20000, 'Scholarship', 1, '2026-11-22 18:04:23'),
(2, 2, 'adjustment', 50000, 'Additional dorm charge', 1, '2026-11-22 18:04:23'),
(3, 2, 'discount', 30000, 'Courtesy discount', 1, '2026-11-22 18:04:24');

-- --------------------------------------------------------

--
-- Table structure for table `deposits`
--

CREATE TABLE `deposits` (
  `id` int(10) UNSIGNED NOT NULL,
  `tenant_id` int(10) UNSIGNED NOT NULL,
  `amount` bigint(20) NOT NULL CHECK (`amount` > 0),
  `received_date` date NOT NULL,
  `refund_amount` bigint(20) DEFAULT NULL CHECK (`refund_amount` >= 0 and `refund_amount` <= `amount`),
  `deduction_reason` text DEFAULT NULL,
  `refunded_date` date DEFAULT NULL,
  `recorded_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `deposits`
--

INSERT INTO `deposits` (`id`, `tenant_id`, `amount`, `received_date`, `refund_amount`, `deduction_reason`, `refunded_date`, `recorded_by`, `created_at`) VALUES
(1, 1, 500000, '2026-11-01', 450000, '500 cleaning deduction', '2026-11-23', 1, '2026-11-22 18:03:50');

-- --------------------------------------------------------

--
-- Table structure for table `expenses`
--

CREATE TABLE `expenses` (
  `id` int(10) UNSIGNED NOT NULL,
  `vendor` varchar(200) NOT NULL DEFAULT '',
  `payment_method` enum('Cash','GCash','Bank transfer') NOT NULL DEFAULT 'Cash',
  `idempotency_key` varchar(100) DEFAULT NULL,
  `voided_at` datetime DEFAULT NULL,
  `voided_by` int(10) UNSIGNED DEFAULT NULL,
  `void_reason` varchar(1000) DEFAULT NULL,
  `category` enum('Utilities','Maintenance','Supplies','Salaries','Other') NOT NULL,
  `description` varchar(255) NOT NULL,
  `amount` bigint(20) NOT NULL CHECK (`amount` > 0),
  `expense_date` date NOT NULL,
  `reference` varchar(150) DEFAULT NULL,
  `recorded_by` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `expenses`
--

INSERT INTO `expenses` (`id`, `vendor`, `payment_method`, `idempotency_key`, `voided_at`, `voided_by`, `void_reason`, `category`, `description`, `amount`, `expense_date`, `reference`, `recorded_by`, `created_at`) VALUES
(1, '', 'Cash', NULL, NULL, NULL, NULL, 'Maintenance', '=SUM(1,2)', 50000, '2026-11-23', 'INV-1', 1, '2026-11-22 18:04:27');

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int(10) UNSIGNED NOT NULL,
  `identity` char(64) NOT NULL,
  `attempted_at` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `login_attempts`
--

INSERT INTO `login_attempts` (`id`, `identity`, `attempted_at`) VALUES
(11, 'b2042f52c5ba1d9af03b78ce6c73c30a5ad4a08c13dedaa1884fcb15e5a17218', 1795370662);

-- --------------------------------------------------------

--
-- Table structure for table `maintenance_requests`
--

CREATE TABLE `maintenance_requests` (
  `id` int(10) UNSIGNED NOT NULL,
  `tenant_id` int(10) UNSIGNED NOT NULL,
  `room_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text NOT NULL,
  `priority` enum('normal','urgent') DEFAULT 'normal',
  `status` enum('open','in_progress','resolved') DEFAULT 'open',
  `admin_note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `maintenance_requests`
--

INSERT INTO `maintenance_requests` (`id`, `tenant_id`, `room_id`, `title`, `description`, `priority`, `status`, `admin_note`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 'Leaking tap', 'Water drips from the room sink.', 'urgent', 'resolved', 'Tap replaced.', '2026-11-22 18:04:26', '2026-11-22 18:04:26');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(10) UNSIGNED NOT NULL,
  `tenant_id` int(10) UNSIGNED NOT NULL,
  `billing_id` int(10) UNSIGNED DEFAULT NULL,
  `type` varchar(30) NOT NULL,
  `email` varchar(254) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `status` enum('queued','sent','failed') DEFAULT 'queued',
  `error` text DEFAULT NULL,
  `sent_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `dedup_key` varchar(150) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `tenant_id`, `billing_id`, `type`, `email`, `subject`, `message`, `status`, `error`, `sent_at`, `created_at`, `dedup_key`) VALUES
(1, 1, 1, 'due_reminder', 'maria@example.com', 'Upcoming payment due', 'Your statement for 2026-11 has an outstanding balance of ₱6,100.00. Due date: 2026-11-30. Open your statement or Make a payment to review the prepared amount and payment instructions. Pending submissions are awaiting verification and do not reduce this balance.', 'queued', NULL, NULL, '2026-11-22 18:03:51', 'due-1-2026-11-30-seven-days-610000'),
(66, 1, 1, 'receipt', 'maria@example.com', 'Payment receipt AD-000001', 'Payment received: ₱5,000.00 via GCash. Remaining balance: ₱1,100.00. Reference: GC-123.', 'queued', NULL, NULL, '2026-11-22 18:04:23', NULL),
(67, 1, 1, 'due_reminder', 'maria@example.com', 'Upcoming payment due', 'Your statement for 2026-11 has an outstanding balance of ₱1,100.00. Due date: 2026-11-30. Open your statement or Make a payment to review the prepared amount and payment instructions. Pending submissions are awaiting verification and do not reduce this balance.', 'queued', NULL, NULL, '2026-11-22 18:04:23', 'due-1-2026-11-30-seven-days-110000'),
(70, 1, 1, 'overdue', 'maria@example.com', 'Payment overdue', 'Your statement for 2026-11 has an outstanding balance of ₱1,100.00. Due date: 2020-01-01. Open your statement or Make a payment to review the prepared amount and payment instructions. Pending submissions are awaiting verification and do not reduce this balance.', 'queued', NULL, NULL, '2026-11-22 18:04:23', 'due-1-2020-01-01-overdue-2026-11-23-110000'),
(80, 1, 2, 'billing', 'maria@example.com', 'Your billing statement is ready', 'Billing period: 2026-12. Amount due: ₱7,470.00. Due date: 2026-12-28.', 'queued', NULL, NULL, '2026-11-22 18:04:23', NULL),
(81, 1, 2, 'receipt', 'maria@example.com', 'Payment receipt AD-000002', 'Payment received: ₱3,000.00 via Personal Payment. Remaining balance: ₱4,470.00. Reference: .', 'queued', NULL, NULL, '2026-11-22 18:04:24', NULL),
(82, 1, 2, 'receipt', 'maria@example.com', 'Payment receipt AD-000003', 'Payment received: ₱2,000.00 via Personal Payment. Remaining balance: ₱2,470.00. Reference: .', 'queued', NULL, NULL, '2026-11-22 18:04:24', NULL),
(83, 1, 2, 'billing', 'maria@example.com', 'Billing statement updated', 'Your revised total is ₱7,170.00. Reason: Courtesy discount', 'queued', NULL, NULL, '2026-11-22 18:04:24', NULL),
(84, 1, 2, 'receipt', 'maria@example.com', 'Payment receipt AD-000004', 'Payment received: ₱2,170.00 via Personal Payment. Remaining balance: ₱0.00. Reference: .', 'queued', NULL, NULL, '2026-11-22 18:04:24', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `occupancy_scans`
--

CREATE TABLE `occupancy_scans` (
  `id` int(10) UNSIGNED NOT NULL,
  `room_id` int(10) UNSIGNED NOT NULL,
  `detected_count` int(11) NOT NULL CHECK (`detected_count` >= 0),
  `registered_count` int(11) NOT NULL,
  `capacity` int(11) NOT NULL,
  `source` enum('manual','camera') NOT NULL,
  `notes` text DEFAULT NULL,
  `scanned_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `occupancy_scans`
--

INSERT INTO `occupancy_scans` (`id`, `room_id`, `detected_count`, `registered_count`, `capacity`, `source`, `notes`, `scanned_by`, `created_at`) VALUES
(1, 2, 4, 1, 6, 'manual', 'Verify count', 1, '2026-11-22 18:04:27');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(10) UNSIGNED NOT NULL,
  `billing_id` int(10) UNSIGNED NOT NULL,
  `tenant_id` int(10) UNSIGNED NOT NULL,
  `amount` bigint(20) NOT NULL CHECK (`amount` > 0),
  `method` enum('GCash','Personal Payment') NOT NULL,
  `payer` varchar(200) NOT NULL,
  `payment_date` date NOT NULL,
  `reference` varchar(150) DEFAULT NULL,
  `received_by` int(10) UNSIGNED NOT NULL,
  `idempotency_key` varchar(100) NOT NULL,
  `balance_after` bigint(20) DEFAULT NULL,
  `voided_at` datetime DEFAULT NULL,
  `voided_by` int(10) UNSIGNED DEFAULT NULL,
  `void_reason` text DEFAULT NULL,
  `gcash_reference` varchar(150) GENERATED ALWAYS AS (case when `method` = 'GCash' then `reference` else NULL end) STORED,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `billing_id`, `tenant_id`, `amount`, `method`, `payer`, `payment_date`, `reference`, `received_by`, `idempotency_key`, `balance_after`, `voided_at`, `voided_by`, `void_reason`, `created_at`) VALUES
(1, 1, 1, 500000, 'GCash', 'Parent Santos', '2026-11-23', 'GC-123', 1, 'first-payment', 110000, NULL, NULL, NULL, '2026-11-22 18:04:23'),
(2, 2, 1, 300000, 'Personal Payment', 'Parent', '2026-11-23', '', 1, 'second-payment', 447000, NULL, NULL, NULL, '2026-11-22 18:04:24'),
(3, 2, 1, 200000, 'Personal Payment', 'Parent', '2026-11-23', '', 1, 'third-payment', 247000, NULL, NULL, NULL, '2026-11-22 18:04:24'),
(4, 2, 1, 217000, 'Personal Payment', 'Parent', '2026-11-23', '', 1, 'final-payment', 0, NULL, NULL, NULL, '2026-11-22 18:04:24');

-- --------------------------------------------------------

--
-- Table structure for table `payment_submissions`
--

CREATE TABLE `payment_submissions` (
  `id` int(10) UNSIGNED NOT NULL,
  `tenant_id` int(10) UNSIGNED NOT NULL,
  `billing_id` int(10) UNSIGNED NOT NULL,
  `amount` bigint(20) NOT NULL CHECK (`amount` > 0),
  `payer` varchar(200) NOT NULL,
  `payment_date` date NOT NULL,
  `reference` varchar(150) NOT NULL,
  `proof_file` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `active_reference` varchar(150) GENERATED ALWAYS AS (case when `status` in ('pending','approved') then `reference` else NULL end) STORED,
  `submission_key` varchar(100) NOT NULL,
  `payment_id` int(10) UNSIGNED DEFAULT NULL,
  `reviewed_by` int(10) UNSIGNED DEFAULT NULL,
  `review_note` text DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `rooms`
--

CREATE TABLE `rooms` (
  `id` int(10) UNSIGNED NOT NULL,
  `number` varchar(50) NOT NULL,
  `capacity` int(11) NOT NULL CHECK (`capacity` between 1 and 30),
  `rent` bigint(20) NOT NULL CHECK (`rent` >= 0),
  `fixed_electricity` bigint(20) DEFAULT NULL CHECK (`fixed_electricity` >= 0),
  `fixed_water` bigint(20) DEFAULT NULL CHECK (`fixed_water` >= 0),
  `status` enum('active','maintenance') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rooms`
--

INSERT INTO `rooms` (`id`, `number`, `capacity`, `rent`, `fixed_electricity`, `fixed_water`, `status`) VALUES
(1, '101', 4, 450000, 65000, 18000, 'active'),
(2, '102', 6, 500000, 85000, 22000, 'active'),
(3, '103', 4, 500000, 110000, 28000, 'active'),
(4, '104', 2, 550000, 75000, 20000, 'active');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `key` varchar(80) NOT NULL,
  `value` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`key`, `value`) VALUES
('business_address', ''),
('business_contact', ''),
('business_name', 'Angelina’s Dormitory'),
('cutoff_day', '15'),
('due_day', '28'),
('gcash_name', 'Angelina'),
('gcash_number', ''),
('office_hours', ''),
('payment_instructions', ''),
('seeded', '1'),
('utility_snapshot_2026-12', '{\"version\":1,\"period\":\"2026-12\",\"as_of\":\"2026-11-23\",\"rooms\":{\"1\":{\"number\":\"101\",\"electricity\":65000,\"water\":18000,\"occupants\":[],\"legacy\":false},\"2\":{\"number\":\"102\",\"electricity\":85000,\"water\":22000,\"occupants\":[1],\"legacy\":false},\"3\":{\"number\":\"103\",\"electricity\":110000,\"water\":28000,\"occupants\":[],\"legacy\":false},\"4\":{\"number\":\"104\",\"electricity\":75000,\"water\":20000,\"occupants\":[],\"legacy\":false}},\"shares\":{\"1\":{\"room\":2,\"assignment\":1,\"occupants\":1,\"electricity\":85000,\"water\":22000,\"legacy\":false}}}');

-- --------------------------------------------------------

--
-- Table structure for table `tenants`
--

CREATE TABLE `tenants` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(200) NOT NULL,
  `email` varchar(254) NOT NULL,
  `contact` varchar(80) NOT NULL,
  `status` enum('active','moved_out') NOT NULL DEFAULT 'active',
  `move_in` date NOT NULL,
  `move_out` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tenants`
--

INSERT INTO `tenants` (`id`, `name`, `email`, `contact`, `status`, `move_in`, `move_out`, `created_at`) VALUES
(1, 'Maria Santos (Demo)', 'maria@example.com', '0917 000 0000', 'moved_out', '2026-11-01', '2026-11-23', '2026-11-22 18:03:49'),
(2, 'Another Tenant', 'other@example.com', '09170000001', 'active', '2026-11-23', NULL, '2026-11-22 18:04:27');

-- --------------------------------------------------------

--
-- Table structure for table `tenant_assignments`
--

CREATE TABLE `tenant_assignments` (
  `id` int(10) UNSIGNED NOT NULL,
  `tenant_id` int(10) UNSIGNED NOT NULL,
  `bed_id` int(10) UNSIGNED NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `active_bed` int(10) UNSIGNED GENERATED ALWAYS AS (case when `end_date` is null then `bed_id` else NULL end) STORED,
  `active_tenant` int(10) UNSIGNED GENERATED ALWAYS AS (case when `end_date` is null then `tenant_id` else NULL end) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tenant_assignments`
--

INSERT INTO `tenant_assignments` (`id`, `tenant_id`, `bed_id`, `start_date`, `end_date`) VALUES
(1, 1, 5, '2026-11-01', '2026-11-23'),
(2, 2, 5, '2026-11-23', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `tenant_inquiries`
--

CREATE TABLE `tenant_inquiries` (
  `id` int(10) UNSIGNED NOT NULL,
  `tenant_id` int(10) UNSIGNED NOT NULL,
  `category` enum('Billing','Payment','Room assignment','Deposit','Other') NOT NULL,
  `subject` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `status` enum('open','resolved') NOT NULL DEFAULT 'open',
  `reply` text DEFAULT NULL,
  `replied_by` int(10) UNSIGNED DEFAULT NULL,
  `replied_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(254) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','staff','tenant') NOT NULL,
  `name` varchar(200) NOT NULL,
  `tenant_id` int(10) UNSIGNED DEFAULT NULL,
  `active` tinyint(4) DEFAULT 1,
  `must_change` tinyint(4) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password_hash`, `role`, `name`, `tenant_id`, `active`, `must_change`) VALUES
(1, 'admin', 'admin@angelinasdormitory.test', '$2y$12$g35fbWQ9ZdCApBdhiyqNDOOmddN5B.l0CQSX2O.s9jsopA3J2GDG.', 'admin', 'Angelina • Administrator', NULL, 1, 0),
(2, 'staff', 'payment.staff@example.com', '$2y$12$y0hxuvQnjbClOKmXBtm38.lL7SOCJzoNdXfSbw/pY12GfRtiV//sS', 'staff', 'Payment Staff', NULL, 1, 0),
(3, 'tenant', 'maria@example.com', '$2y$12$Q/EOe/F8je8u6sazgeWUDe5OzvZB5Z1BkSgQpHB6d24Tn8.bA5uiC', 'tenant', 'Maria Santos', 1, 1, 0),
(4, 'managed.staff', 'managed.staff@example.com', '$2y$12$0LYvlB7xSJ6hSQ.GmjBuKuJoyumi90pv3A1/1vKFla9N0R5rsi4J.', 'staff', 'Managed Staff', NULL, 1, 0),
(5, 'managed.admin', 'managed.admin@example.com', '$2y$12$O6aFBBP4rX3s30kNHRdNNOHAmtXY4O8a9sm4oRiMzOxlaK3ZS2Xq.', 'admin', 'Managed Admin', NULL, 1, 0),
(6, 'another', 'other@example.com', '$2y$12$Yum1Ti4Yc7FoJSSvhYUqHOQyapaLoD3uCf3viWApkZrAVF8VTz242', 'tenant', 'Another Tenant', 2, 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `utility_charges`
--

CREATE TABLE `utility_charges` (
  `id` int(10) UNSIGNED NOT NULL,
  `billing_id` int(10) UNSIGNED NOT NULL,
  `type` enum('water','electricity') NOT NULL,
  `amount` bigint(20) NOT NULL CHECK (`amount` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `utility_charges`
--

INSERT INTO `utility_charges` (`id`, `billing_id`, `type`, `amount`) VALUES
(1, 1, 'electricity', 80000),
(2, 1, 'water', 30000),
(3, 2, 'electricity', 85000),
(4, 2, 'water', 22000);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_two_factor`
--
ALTER TABLE `admin_two_factor`
  ADD PRIMARY KEY (`user_id`);

--
-- Indexes for table `admin_two_factor_recovery`
--
ALTER TABLE `admin_two_factor_recovery`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`,`used_at`);

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `bed_spaces`
--
ALTER TABLE `bed_spaces`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `room_id` (`room_id`,`label`);

--
-- Indexes for table `billing`
--
ALTER TABLE `billing`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `tenant_id` (`tenant_id`,`period`),
  ADD KEY `due_date` (`due_date`),
  ADD KEY `assignment_id` (`assignment_id`),
  ADD KEY `carried_to` (`carried_to`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `billing_adjustments`
--
ALTER TABLE `billing_adjustments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `billing_id` (`billing_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `deposits`
--
ALTER TABLE `deposits`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tenant_id` (`tenant_id`),
  ADD KEY `recorded_by` (`recorded_by`);

--
-- Indexes for table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idempotency_key` (`idempotency_key`),
  ADD KEY `recorded_by` (`recorded_by`),
  ADD KEY `fk_expense_voider` (`voided_by`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `identity` (`identity`,`attempted_at`);

--
-- Indexes for table `maintenance_requests`
--
ALTER TABLE `maintenance_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tenant_id` (`tenant_id`),
  ADD KEY `room_id` (`room_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `dedup_key` (`dedup_key`),
  ADD KEY `tenant_id` (`tenant_id`),
  ADD KEY `billing_id` (`billing_id`);

--
-- Indexes for table `occupancy_scans`
--
ALTER TABLE `occupancy_scans`
  ADD PRIMARY KEY (`id`),
  ADD KEY `room_id` (`room_id`),
  ADD KEY `scanned_by` (`scanned_by`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idempotency_key` (`idempotency_key`),
  ADD UNIQUE KEY `gcash_reference` (`gcash_reference`),
  ADD KEY `payment_date` (`payment_date`),
  ADD KEY `billing_id` (`billing_id`),
  ADD KEY `tenant_id` (`tenant_id`),
  ADD KEY `received_by` (`received_by`),
  ADD KEY `voided_by` (`voided_by`);

--
-- Indexes for table `payment_submissions`
--
ALTER TABLE `payment_submissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `submission_key` (`submission_key`),
  ADD UNIQUE KEY `active_reference` (`active_reference`),
  ADD UNIQUE KEY `payment_id` (`payment_id`),
  ADD KEY `tenant_id` (`tenant_id`),
  ADD KEY `billing_id` (`billing_id`),
  ADD KEY `reviewed_by` (`reviewed_by`);

--
-- Indexes for table `rooms`
--
ALTER TABLE `rooms`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `number` (`number`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`key`);

--
-- Indexes for table `tenants`
--
ALTER TABLE `tenants`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tenant_assignments`
--
ALTER TABLE `tenant_assignments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `active_bed` (`active_bed`),
  ADD UNIQUE KEY `active_tenant` (`active_tenant`),
  ADD KEY `tenant_id` (`tenant_id`),
  ADD KEY `bed_id` (`bed_id`);

--
-- Indexes for table `tenant_inquiries`
--
ALTER TABLE `tenant_inquiries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tenant_id` (`tenant_id`),
  ADD KEY `replied_by` (`replied_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `tenant_id` (`tenant_id`),
  ADD UNIQUE KEY `uq_users_email` (`email`);

--
-- Indexes for table `utility_charges`
--
ALTER TABLE `utility_charges`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `billing_id` (`billing_id`,`type`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_two_factor_recovery`
--
ALTER TABLE `admin_two_factor_recovery`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT for table `bed_spaces`
--
ALTER TABLE `bed_spaces`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `billing`
--
ALTER TABLE `billing`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `billing_adjustments`
--
ALTER TABLE `billing_adjustments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `deposits`
--
ALTER TABLE `deposits`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `maintenance_requests`
--
ALTER TABLE `maintenance_requests`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=85;

--
-- AUTO_INCREMENT for table `occupancy_scans`
--
ALTER TABLE `occupancy_scans`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `payment_submissions`
--
ALTER TABLE `payment_submissions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `rooms`
--
ALTER TABLE `rooms`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `tenants`
--
ALTER TABLE `tenants`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `tenant_assignments`
--
ALTER TABLE `tenant_assignments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `tenant_inquiries`
--
ALTER TABLE `tenant_inquiries`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `utility_charges`
--
ALTER TABLE `utility_charges`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin_two_factor`
--
ALTER TABLE `admin_two_factor`
  ADD CONSTRAINT `admin_two_factor_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `admin_two_factor_recovery`
--
ALTER TABLE `admin_two_factor_recovery`
  ADD CONSTRAINT `admin_two_factor_recovery_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `announcements`
--
ALTER TABLE `announcements`
  ADD CONSTRAINT `announcements_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `bed_spaces`
--
ALTER TABLE `bed_spaces`
  ADD CONSTRAINT `bed_spaces_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`);

--
-- Constraints for table `billing`
--
ALTER TABLE `billing`
  ADD CONSTRAINT `billing_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  ADD CONSTRAINT `billing_ibfk_2` FOREIGN KEY (`assignment_id`) REFERENCES `tenant_assignments` (`id`),
  ADD CONSTRAINT `billing_ibfk_3` FOREIGN KEY (`carried_to`) REFERENCES `billing` (`id`),
  ADD CONSTRAINT `billing_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `billing_adjustments`
--
ALTER TABLE `billing_adjustments`
  ADD CONSTRAINT `billing_adjustments_ibfk_1` FOREIGN KEY (`billing_id`) REFERENCES `billing` (`id`),
  ADD CONSTRAINT `billing_adjustments_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `deposits`
--
ALTER TABLE `deposits`
  ADD CONSTRAINT `deposits_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  ADD CONSTRAINT `deposits_ibfk_2` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `expenses`
--
ALTER TABLE `expenses`
  ADD CONSTRAINT `expenses_ibfk_1` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_expense_voider` FOREIGN KEY (`voided_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `maintenance_requests`
--
ALTER TABLE `maintenance_requests`
  ADD CONSTRAINT `maintenance_requests_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  ADD CONSTRAINT `maintenance_requests_ibfk_2` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  ADD CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`billing_id`) REFERENCES `billing` (`id`);

--
-- Constraints for table `occupancy_scans`
--
ALTER TABLE `occupancy_scans`
  ADD CONSTRAINT `occupancy_scans_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`),
  ADD CONSTRAINT `occupancy_scans_ibfk_2` FOREIGN KEY (`scanned_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`billing_id`) REFERENCES `billing` (`id`),
  ADD CONSTRAINT `payments_ibfk_2` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  ADD CONSTRAINT `payments_ibfk_3` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `payments_ibfk_4` FOREIGN KEY (`voided_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `payment_submissions`
--
ALTER TABLE `payment_submissions`
  ADD CONSTRAINT `payment_submissions_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  ADD CONSTRAINT `payment_submissions_ibfk_2` FOREIGN KEY (`billing_id`) REFERENCES `billing` (`id`),
  ADD CONSTRAINT `payment_submissions_ibfk_3` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`),
  ADD CONSTRAINT `payment_submissions_ibfk_4` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `tenant_assignments`
--
ALTER TABLE `tenant_assignments`
  ADD CONSTRAINT `tenant_assignments_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  ADD CONSTRAINT `tenant_assignments_ibfk_2` FOREIGN KEY (`bed_id`) REFERENCES `bed_spaces` (`id`);

--
-- Constraints for table `tenant_inquiries`
--
ALTER TABLE `tenant_inquiries`
  ADD CONSTRAINT `tenant_inquiries_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  ADD CONSTRAINT `tenant_inquiries_ibfk_2` FOREIGN KEY (`replied_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`);

--
-- Constraints for table `utility_charges`
--
ALTER TABLE `utility_charges`
  ADD CONSTRAINT `utility_charges_ibfk_1` FOREIGN KEY (`billing_id`) REFERENCES `billing` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
