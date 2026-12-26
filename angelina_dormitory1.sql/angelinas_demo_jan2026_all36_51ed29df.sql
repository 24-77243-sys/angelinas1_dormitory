-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 26, 2026 at 07:38 AM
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
-- Database: `angelinas_demo_jan2026_all36_51ed29df`
--

-- --------------------------------------------------------

--
-- Table structure for table `advance_applications`
--

CREATE TABLE `advance_applications` (
  `id` int(10) UNSIGNED NOT NULL,
  `advance_payment_id` int(10) UNSIGNED NOT NULL,
  `tenant_id` int(10) UNSIGNED NOT NULL,
  `billing_id` int(10) UNSIGNED NOT NULL,
  `amount` bigint(20) NOT NULL CHECK (`amount` > 0),
  `applied_at` datetime NOT NULL DEFAULT current_timestamp(),
  `applied_by` int(10) UNSIGNED DEFAULT NULL,
  `voided_at` datetime DEFAULT NULL,
  `voided_by` int(10) UNSIGNED DEFAULT NULL,
  `void_reason` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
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
(1, NULL, 'System initialized', NULL, NULL, 'Initial rooms and clearly labeled demonstration tenant created.', '2026-12-03 19:58:40'),
(2, 1, 'Created simulated January 2026 billing for 36 demo tenants', 'billing', NULL, 'Isolated demo database. All seven demo rooms billed. Utilities per tenant: 4 occupants ₱750–₱1,000; 6 occupants ₱1,000–₱1,200. 12 GCash and 24 Cash simulated full-payment transactions.', '2026-12-03 19:58:40'),
(3, 1, 'Logged in', '', NULL, '', '2026-12-03 20:01:41');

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
(16, 4, 'Bed 2'),
(35, 4, 'Bed 3'),
(36, 4, 'Bed 4'),
(17, 5, 'Bed 1'),
(18, 5, 'Bed 2'),
(19, 5, 'Bed 3'),
(20, 5, 'Bed 4'),
(21, 5, 'Bed 5'),
(22, 5, 'Bed 6'),
(23, 6, 'Bed 1'),
(24, 6, 'Bed 2'),
(25, 6, 'Bed 3'),
(26, 6, 'Bed 4'),
(27, 6, 'Bed 5'),
(28, 6, 'Bed 6'),
(29, 7, 'Bed 1'),
(30, 7, 'Bed 2'),
(31, 7, 'Bed 3'),
(32, 7, 'Bed 4'),
(33, 7, 'Bed 5'),
(34, 7, 'Bed 6');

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
  `deposit_credit` bigint(20) NOT NULL DEFAULT 0 CHECK (`deposit_credit` >= 0),
  `advance_credit` bigint(20) NOT NULL DEFAULT 0 CHECK (`advance_credit` >= 0),
  `carried_to` int(10) UNSIGNED DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `billing`
--

INSERT INTO `billing` (`id`, `tenant_id`, `assignment_id`, `period`, `cutoff`, `due_date`, `rent`, `electricity`, `water`, `previous_balance`, `total_due`, `deposit_credit`, `advance_credit`, `carried_to`, `created_by`, `created_at`) VALUES
(1, 1, 1, '2026-12', '2026-12-15', '2026-12-31', 500000, 80000, 30000, 0, 610000, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(2, 2, 2, '2026-01', '2026-01-15', '2026-01-28', 450000, 64400, 17000, 0, 531400, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(3, 3, 3, '2026-01', '2026-01-15', '2026-01-28', 450000, 58300, 28600, 0, 536900, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(4, 4, 4, '2026-01', '2026-01-15', '2026-01-28', 450000, 67500, 26200, 0, 543700, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(5, 5, 5, '2026-01', '2026-01-15', '2026-01-28', 450000, 55900, 22800, 0, 528700, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(6, 6, 6, '2026-01', '2026-01-15', '2026-01-28', 450000, 56200, 21800, 0, 528000, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(7, 7, 7, '2026-01', '2026-01-15', '2026-01-28', 450000, 76800, 22900, 0, 549700, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(8, 8, 8, '2026-01', '2026-01-15', '2026-01-28', 450000, 70000, 20900, 0, 540900, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(9, 9, 9, '2026-01', '2026-01-15', '2026-01-28', 450000, 68500, 19200, 0, 537700, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(10, 10, 10, '2026-01', '2026-01-15', '2026-01-28', 450000, 69800, 27100, 0, 546900, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(11, 11, 11, '2026-01', '2026-01-15', '2026-01-28', 450000, 73400, 23100, 0, 546500, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(12, 12, 12, '2026-01', '2026-01-15', '2026-01-28', 450000, 57000, 26700, 0, 533700, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(13, 13, 13, '2026-01', '2026-01-15', '2026-01-28', 450000, 74900, 24900, 0, 549800, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(14, 14, 14, '2026-01', '2026-01-15', '2026-01-28', 500000, 79600, 32500, 0, 612100, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(15, 15, 15, '2026-01', '2026-01-15', '2026-01-28', 500000, 94700, 23600, 0, 618300, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(16, 16, 16, '2026-01', '2026-01-15', '2026-01-28', 500000, 75400, 26400, 0, 601800, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(17, 17, 17, '2026-01', '2026-01-15', '2026-01-28', 500000, 74400, 35000, 0, 609400, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(18, 18, 18, '2026-01', '2026-01-15', '2026-01-28', 500000, 88500, 22100, 0, 610600, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(19, 19, 19, '2026-01', '2026-01-15', '2026-01-28', 500000, 74200, 31800, 0, 606000, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(20, 20, 20, '2026-01', '2026-01-15', '2026-01-28', 500000, 80200, 22500, 0, 602700, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(21, 21, 21, '2026-01', '2026-01-15', '2026-01-28', 500000, 83200, 20800, 0, 604000, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(22, 22, 22, '2026-01', '2026-01-15', '2026-01-28', 500000, 80800, 38000, 0, 618800, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(23, 23, 23, '2026-01', '2026-01-15', '2026-01-28', 500000, 76800, 32800, 0, 609600, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(24, 24, 24, '2026-01', '2026-01-15', '2026-01-28', 500000, 82200, 24500, 0, 606700, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(25, 25, 25, '2026-01', '2026-01-15', '2026-01-28', 500000, 80000, 39400, 0, 619400, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(26, 26, 26, '2026-01', '2026-01-15', '2026-01-28', 500000, 75200, 36900, 0, 612100, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(27, 27, 27, '2026-01', '2026-01-15', '2026-01-28', 500000, 79900, 23800, 0, 603700, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(28, 28, 28, '2026-01', '2026-01-15', '2026-01-28', 500000, 71700, 30700, 0, 602400, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(29, 29, 29, '2026-01', '2026-01-15', '2026-01-28', 500000, 79000, 38900, 0, 617900, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(30, 30, 30, '2026-01', '2026-01-15', '2026-01-28', 500000, 90500, 25500, 0, 616000, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(31, 31, 31, '2026-01', '2026-01-15', '2026-01-28', 500000, 76900, 39600, 0, 616500, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(32, 32, 32, '2026-01', '2026-01-15', '2026-01-28', 500000, 73600, 27200, 0, 600800, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(33, 33, 33, '2026-01', '2026-01-15', '2026-01-28', 500000, 94700, 25100, 0, 619800, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(34, 34, 34, '2026-01', '2026-01-15', '2026-01-28', 500000, 78200, 28900, 0, 607100, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(35, 35, 35, '2026-01', '2026-01-15', '2026-01-28', 500000, 82900, 23300, 0, 606200, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(36, 36, 36, '2026-01', '2026-01-15', '2026-01-28', 500000, 81800, 36700, 0, 618500, 0, 0, NULL, 1, '2026-12-03 19:58:40'),
(37, 37, 37, '2026-01', '2026-01-15', '2026-01-28', 500000, 93600, 26300, 0, 619900, 0, 0, NULL, 1, '2026-12-03 19:58:40');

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

-- --------------------------------------------------------

--
-- Table structure for table `billing_utility_waivers`
--

CREATE TABLE `billing_utility_waivers` (
  `id` int(10) UNSIGNED NOT NULL,
  `billing_id` int(10) UNSIGNED NOT NULL,
  `tenant_id` int(10) UNSIGNED NOT NULL,
  `period` char(7) NOT NULL,
  `original_electricity` bigint(20) NOT NULL CHECK (`original_electricity` >= 0),
  `original_water` bigint(20) NOT NULL CHECK (`original_water` >= 0),
  `waived_amount` bigint(20) NOT NULL CHECK (`waived_amount` >= 0),
  `status` enum('WAIVED') NOT NULL DEFAULT 'WAIVED',
  `reason` text NOT NULL,
  `review_required` tinyint(1) NOT NULL DEFAULT 0,
  `review_note` text DEFAULT NULL,
  `applied_by` int(10) UNSIGNED DEFAULT NULL,
  `applied_at` datetime NOT NULL DEFAULT current_timestamp(),
  `reviewed_by` int(10) UNSIGNED DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `review_resolution` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cash_payment_requests`
--

CREATE TABLE `cash_payment_requests` (
  `id` int(10) UNSIGNED NOT NULL,
  `request_key` varchar(100) NOT NULL,
  `tenant_id` int(10) UNSIGNED NOT NULL,
  `billing_id` int(10) UNSIGNED NOT NULL,
  `amount` bigint(20) NOT NULL CHECK (`amount` > 0),
  `payer` varchar(200) NOT NULL,
  `status` enum('pending','confirmed','declined') NOT NULL DEFAULT 'pending',
  `payment_id` int(10) UNSIGNED DEFAULT NULL,
  `review_note` text DEFAULT NULL,
  `reviewed_by` int(10) UNSIGNED DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
  `applied_billing_id` int(10) UNSIGNED DEFAULT NULL,
  `applied_amount` bigint(20) NOT NULL DEFAULT 0 CHECK (`applied_amount` >= 0),
  `applied_at` datetime DEFAULT NULL,
  `recorded_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `deposits`
--

INSERT INTO `deposits` (`id`, `tenant_id`, `amount`, `received_date`, `refund_amount`, `deduction_reason`, `refunded_date`, `applied_billing_id`, `applied_amount`, `applied_at`, `recorded_by`, `created_at`) VALUES
(1, 1, 500000, '2026-12-01', NULL, NULL, NULL, NULL, 0, NULL, 1, '2026-12-03 19:58:40');

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int(10) UNSIGNED NOT NULL,
  `identity` char(64) NOT NULL,
  `attempted_at` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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

-- --------------------------------------------------------

--
-- Table structure for table `move_out_requests`
--

CREATE TABLE `move_out_requests` (
  `id` int(10) UNSIGNED NOT NULL,
  `tenant_id` int(10) UNSIGNED NOT NULL,
  `requested_by` int(10) UNSIGNED NOT NULL,
  `room_id` int(10) UNSIGNED DEFAULT NULL,
  `bed_id` int(10) UNSIGNED DEFAULT NULL,
  `room_number` varchar(50) DEFAULT NULL,
  `bed_label` varchar(50) DEFAULT NULL,
  `deposit_id` int(10) UNSIGNED DEFAULT NULL,
  `deposit_amount` bigint(20) NOT NULL DEFAULT 0,
  `covered_month` char(7) DEFAULT NULL,
  `requested_move_out_date` date NOT NULL,
  `approved_move_out_date` date DEFAULT NULL,
  `actual_move_out_date` date DEFAULT NULL,
  `status` enum('pending','approved','rejected','cancelled','completed') NOT NULL DEFAULT 'pending',
  `tenant_note` text DEFAULT NULL,
  `admin_note` text DEFAULT NULL,
  `reviewed_by` int(10) UNSIGNED DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `processed_at` datetime DEFAULT NULL,
  `billing_id` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_otps`
--

CREATE TABLE `password_reset_otps` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `email` varchar(254) NOT NULL,
  `otp_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `max_attempts` tinyint(3) UNSIGNED NOT NULL DEFAULT 5,
  `resend_available_at` datetime NOT NULL,
  `verified_at` datetime DEFAULT NULL,
  `used_at` datetime DEFAULT NULL,
  `request_ip_hash` char(64) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(10) UNSIGNED NOT NULL,
  `billing_id` int(10) UNSIGNED DEFAULT NULL,
  `tenant_id` int(10) UNSIGNED NOT NULL,
  `amount` bigint(20) NOT NULL CHECK (`amount` > 0),
  `method` enum('GCash','Cash','Personal Payment','Deposit') NOT NULL,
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
(1, 2, 2, 531400, 'Cash', 'DEMO January 2026 Tenant 01', '2026-01-20', 'DEMO-JAN26-CASH-01', 1, 'demo-jan2026-all36-01', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(2, 3, 3, 536900, 'Cash', 'DEMO January 2026 Tenant 02', '2026-01-25', 'DEMO-JAN26-CASH-02', 1, 'demo-jan2026-all36-02', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(3, 4, 4, 543700, 'Cash', 'DEMO January 2026 Tenant 03', '2026-01-25', 'DEMO-JAN26-CASH-03', 1, 'demo-jan2026-all36-03', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(4, 5, 5, 528700, 'Cash', 'DEMO January 2026 Tenant 04', '2026-01-20', 'DEMO-JAN26-CASH-04', 1, 'demo-jan2026-all36-04', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(5, 6, 6, 528000, 'GCash', 'DEMO January 2026 Tenant 05', '2026-01-22', 'DEMO-JAN26-GCASH-05', 1, 'demo-jan2026-all36-05', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(6, 7, 7, 549700, 'Cash', 'DEMO January 2026 Tenant 06', '2026-01-25', 'DEMO-JAN26-CASH-06', 1, 'demo-jan2026-all36-06', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(7, 8, 8, 540900, 'GCash', 'DEMO January 2026 Tenant 07', '2026-01-30', 'DEMO-JAN26-GCASH-07', 1, 'demo-jan2026-all36-07', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(8, 9, 9, 537700, 'Cash', 'DEMO January 2026 Tenant 08', '2026-01-25', 'DEMO-JAN26-CASH-08', 1, 'demo-jan2026-all36-08', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(9, 10, 10, 546900, 'GCash', 'DEMO January 2026 Tenant 09', '2026-01-22', 'DEMO-JAN26-GCASH-09', 1, 'demo-jan2026-all36-09', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(10, 11, 11, 546500, 'GCash', 'DEMO January 2026 Tenant 10', '2026-01-30', 'DEMO-JAN26-GCASH-10', 1, 'demo-jan2026-all36-10', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(11, 12, 12, 533700, 'Cash', 'DEMO January 2026 Tenant 11', '2026-01-25', 'DEMO-JAN26-CASH-11', 1, 'demo-jan2026-all36-11', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(12, 13, 13, 549800, 'GCash', 'DEMO January 2026 Tenant 12', '2026-01-31', 'DEMO-JAN26-GCASH-12', 1, 'demo-jan2026-all36-12', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(13, 14, 14, 612100, 'Cash', 'DEMO January 2026 Tenant 13', '2026-01-27', 'DEMO-JAN26-CASH-13', 1, 'demo-jan2026-all36-13', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(14, 15, 15, 618300, 'GCash', 'DEMO January 2026 Tenant 14', '2026-01-30', 'DEMO-JAN26-GCASH-14', 1, 'demo-jan2026-all36-14', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(15, 16, 16, 601800, 'Cash', 'DEMO January 2026 Tenant 15', '2026-01-20', 'DEMO-JAN26-CASH-15', 1, 'demo-jan2026-all36-15', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(16, 17, 17, 609400, 'GCash', 'DEMO January 2026 Tenant 16', '2026-01-25', 'DEMO-JAN26-GCASH-16', 1, 'demo-jan2026-all36-16', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(17, 18, 18, 610600, 'GCash', 'DEMO January 2026 Tenant 17', '2026-01-24', 'DEMO-JAN26-GCASH-17', 1, 'demo-jan2026-all36-17', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(18, 19, 19, 606000, 'GCash', 'DEMO January 2026 Tenant 18', '2026-01-29', 'DEMO-JAN26-GCASH-18', 1, 'demo-jan2026-all36-18', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(19, 20, 20, 602700, 'Cash', 'DEMO January 2026 Tenant 19', '2026-01-21', 'DEMO-JAN26-CASH-19', 1, 'demo-jan2026-all36-19', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(20, 21, 21, 604000, 'Cash', 'DEMO January 2026 Tenant 20', '2026-01-24', 'DEMO-JAN26-CASH-20', 1, 'demo-jan2026-all36-20', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(21, 22, 22, 618800, 'Cash', 'DEMO January 2026 Tenant 21', '2026-01-25', 'DEMO-JAN26-CASH-21', 1, 'demo-jan2026-all36-21', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(22, 23, 23, 609600, 'Cash', 'DEMO January 2026 Tenant 22', '2026-01-29', 'DEMO-JAN26-CASH-22', 1, 'demo-jan2026-all36-22', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(23, 24, 24, 606700, 'GCash', 'DEMO January 2026 Tenant 23', '2026-01-26', 'DEMO-JAN26-GCASH-23', 1, 'demo-jan2026-all36-23', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(24, 25, 25, 619400, 'Cash', 'DEMO January 2026 Tenant 24', '2026-01-23', 'DEMO-JAN26-CASH-24', 1, 'demo-jan2026-all36-24', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(25, 26, 26, 612100, 'Cash', 'DEMO January 2026 Tenant 25', '2026-01-21', 'DEMO-JAN26-CASH-25', 1, 'demo-jan2026-all36-25', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(26, 27, 27, 603700, 'Cash', 'DEMO January 2026 Tenant 26', '2026-01-26', 'DEMO-JAN26-CASH-26', 1, 'demo-jan2026-all36-26', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(27, 28, 28, 602400, 'Cash', 'DEMO January 2026 Tenant 27', '2026-01-25', 'DEMO-JAN26-CASH-27', 1, 'demo-jan2026-all36-27', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(28, 29, 29, 617900, 'Cash', 'DEMO January 2026 Tenant 28', '2026-01-24', 'DEMO-JAN26-CASH-28', 1, 'demo-jan2026-all36-28', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(29, 30, 30, 616000, 'Cash', 'DEMO January 2026 Tenant 29', '2026-01-23', 'DEMO-JAN26-CASH-29', 1, 'demo-jan2026-all36-29', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(30, 31, 31, 616500, 'Cash', 'DEMO January 2026 Tenant 30', '2026-01-21', 'DEMO-JAN26-CASH-30', 1, 'demo-jan2026-all36-30', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(31, 32, 32, 600800, 'GCash', 'DEMO January 2026 Tenant 31', '2026-01-27', 'DEMO-JAN26-GCASH-31', 1, 'demo-jan2026-all36-31', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(32, 33, 33, 619800, 'Cash', 'DEMO January 2026 Tenant 32', '2026-01-28', 'DEMO-JAN26-CASH-32', 1, 'demo-jan2026-all36-32', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(33, 34, 34, 607100, 'Cash', 'DEMO January 2026 Tenant 33', '2026-01-26', 'DEMO-JAN26-CASH-33', 1, 'demo-jan2026-all36-33', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(34, 35, 35, 606200, 'GCash', 'DEMO January 2026 Tenant 34', '2026-01-21', 'DEMO-JAN26-GCASH-34', 1, 'demo-jan2026-all36-34', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(35, 36, 36, 618500, 'Cash', 'DEMO January 2026 Tenant 35', '2026-01-20', 'DEMO-JAN26-CASH-35', 1, 'demo-jan2026-all36-35', 0, NULL, NULL, NULL, '2026-12-03 19:58:40'),
(36, 37, 37, 619900, 'Cash', 'DEMO January 2026 Tenant 36', '2026-01-26', 'DEMO-JAN26-CASH-36', 1, 'demo-jan2026-all36-36', 0, NULL, NULL, NULL, '2026-12-03 19:58:40');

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
(1, 'DEMO-JAN26-4P-01', 4, 450000, 65000, 18000, 'active'),
(2, 'DEMO-JAN26-6P-01', 6, 500000, 85000, 22000, 'active'),
(3, 'DEMO-JAN26-4P-02', 4, 450000, 110000, 28000, 'active'),
(4, 'DEMO-JAN26-4P-03', 4, 450000, 75000, 20000, 'active'),
(5, 'DEMO-JAN26-6P-02', 6, 500000, NULL, NULL, 'active'),
(6, 'DEMO-JAN26-6P-03', 6, 500000, NULL, NULL, 'active'),
(7, 'DEMO-JAN26-6P-04', 6, 500000, NULL, NULL, 'active');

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
('initial_billing_activation_baseline', '{\"max_tenant_id\": 37, \"activated_at\": \"2026-12-03 20:01:19\"}'),
('office_payments_enabled', '1'),
('payment_instructions', ''),
('seeded', '1');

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
  `final_covered_period` char(7) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tenants`
--

INSERT INTO `tenants` (`id`, `name`, `email`, `contact`, `status`, `move_in`, `move_out`, `final_covered_period`, `created_at`) VALUES
(1, 'Maria Santos (Demo)', 'maria@example.com', '0917 000 0000', 'moved_out', '2026-12-01', '2026-01-31', NULL, '2026-12-03 19:58:39'),
(2, 'DEMO January 2026 Tenant 01', 'demo.jan2026.all36.01@example.test', '000-260-0001', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(3, 'DEMO January 2026 Tenant 02', 'demo.jan2026.all36.02@example.test', '000-260-0002', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(4, 'DEMO January 2026 Tenant 03', 'demo.jan2026.all36.03@example.test', '000-260-0003', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(5, 'DEMO January 2026 Tenant 04', 'demo.jan2026.all36.04@example.test', '000-260-0004', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(6, 'DEMO January 2026 Tenant 05', 'demo.jan2026.all36.05@example.test', '000-260-0005', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(7, 'DEMO January 2026 Tenant 06', 'demo.jan2026.all36.06@example.test', '000-260-0006', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(8, 'DEMO January 2026 Tenant 07', 'demo.jan2026.all36.07@example.test', '000-260-0007', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(9, 'DEMO January 2026 Tenant 08', 'demo.jan2026.all36.08@example.test', '000-260-0008', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(10, 'DEMO January 2026 Tenant 09', 'demo.jan2026.all36.09@example.test', '000-260-0009', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(11, 'DEMO January 2026 Tenant 10', 'demo.jan2026.all36.10@example.test', '000-260-0010', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(12, 'DEMO January 2026 Tenant 11', 'demo.jan2026.all36.11@example.test', '000-260-0011', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(13, 'DEMO January 2026 Tenant 12', 'demo.jan2026.all36.12@example.test', '000-260-0012', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(14, 'DEMO January 2026 Tenant 13', 'demo.jan2026.all36.13@example.test', '000-260-0013', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(15, 'DEMO January 2026 Tenant 14', 'demo.jan2026.all36.14@example.test', '000-260-0014', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(16, 'DEMO January 2026 Tenant 15', 'demo.jan2026.all36.15@example.test', '000-260-0015', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(17, 'DEMO January 2026 Tenant 16', 'demo.jan2026.all36.16@example.test', '000-260-0016', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(18, 'DEMO January 2026 Tenant 17', 'demo.jan2026.all36.17@example.test', '000-260-0017', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(19, 'DEMO January 2026 Tenant 18', 'demo.jan2026.all36.18@example.test', '000-260-0018', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(20, 'DEMO January 2026 Tenant 19', 'demo.jan2026.all36.19@example.test', '000-260-0019', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(21, 'DEMO January 2026 Tenant 20', 'demo.jan2026.all36.20@example.test', '000-260-0020', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(22, 'DEMO January 2026 Tenant 21', 'demo.jan2026.all36.21@example.test', '000-260-0021', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(23, 'DEMO January 2026 Tenant 22', 'demo.jan2026.all36.22@example.test', '000-260-0022', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(24, 'DEMO January 2026 Tenant 23', 'demo.jan2026.all36.23@example.test', '000-260-0023', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(25, 'DEMO January 2026 Tenant 24', 'demo.jan2026.all36.24@example.test', '000-260-0024', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(26, 'DEMO January 2026 Tenant 25', 'demo.jan2026.all36.25@example.test', '000-260-0025', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(27, 'DEMO January 2026 Tenant 26', 'demo.jan2026.all36.26@example.test', '000-260-0026', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(28, 'DEMO January 2026 Tenant 27', 'demo.jan2026.all36.27@example.test', '000-260-0027', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(29, 'DEMO January 2026 Tenant 28', 'demo.jan2026.all36.28@example.test', '000-260-0028', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(30, 'DEMO January 2026 Tenant 29', 'demo.jan2026.all36.29@example.test', '000-260-0029', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(31, 'DEMO January 2026 Tenant 30', 'demo.jan2026.all36.30@example.test', '000-260-0030', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(32, 'DEMO January 2026 Tenant 31', 'demo.jan2026.all36.31@example.test', '000-260-0031', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(33, 'DEMO January 2026 Tenant 32', 'demo.jan2026.all36.32@example.test', '000-260-0032', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(34, 'DEMO January 2026 Tenant 33', 'demo.jan2026.all36.33@example.test', '000-260-0033', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(35, 'DEMO January 2026 Tenant 34', 'demo.jan2026.all36.34@example.test', '000-260-0034', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(36, 'DEMO January 2026 Tenant 35', 'demo.jan2026.all36.35@example.test', '000-260-0035', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40'),
(37, 'DEMO January 2026 Tenant 36', 'demo.jan2026.all36.36@example.test', '000-260-0036', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:58:40');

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
(1, 1, 5, '2026-12-01', '2026-01-31'),
(2, 2, 1, '2025-12-01', NULL),
(3, 3, 2, '2025-12-01', NULL),
(4, 4, 3, '2025-12-01', NULL),
(5, 5, 4, '2025-12-01', NULL),
(6, 6, 11, '2025-12-01', NULL),
(7, 7, 12, '2025-12-01', NULL),
(8, 8, 13, '2025-12-01', NULL),
(9, 9, 14, '2025-12-01', NULL),
(10, 10, 15, '2025-12-01', NULL),
(11, 11, 16, '2025-12-01', NULL),
(12, 12, 35, '2025-12-01', NULL),
(13, 13, 36, '2025-12-01', NULL),
(14, 14, 5, '2025-12-01', NULL),
(15, 15, 6, '2025-12-01', NULL),
(16, 16, 7, '2025-12-01', NULL),
(17, 17, 8, '2025-12-01', NULL),
(18, 18, 9, '2025-12-01', NULL),
(19, 19, 10, '2025-12-01', NULL),
(20, 20, 17, '2025-12-01', NULL),
(21, 21, 18, '2025-12-01', NULL),
(22, 22, 19, '2025-12-01', NULL),
(23, 23, 20, '2025-12-01', NULL),
(24, 24, 21, '2025-12-01', NULL),
(25, 25, 22, '2025-12-01', NULL),
(26, 26, 23, '2025-12-01', NULL),
(27, 27, 24, '2025-12-01', NULL),
(28, 28, 25, '2025-12-01', NULL),
(29, 29, 26, '2025-12-01', NULL),
(30, 30, 27, '2025-12-01', NULL),
(31, 31, 28, '2025-12-01', NULL),
(32, 32, 29, '2025-12-01', NULL),
(33, 33, 30, '2025-12-01', NULL),
(34, 34, 31, '2025-12-01', NULL),
(35, 35, 32, '2025-12-01', NULL),
(36, 36, 33, '2025-12-01', NULL),
(37, 37, 34, '2025-12-01', NULL);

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
-- Table structure for table `tenant_qr_codes`
--

CREATE TABLE `tenant_qr_codes` (
  `id` int(10) UNSIGNED NOT NULL,
  `tenant_id` int(10) UNSIGNED NOT NULL,
  `token` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `status` enum('active','revoked') NOT NULL DEFAULT 'active',
  `active_tenant` int(10) UNSIGNED GENERATED ALWAYS AS (case when `status` = 'active' then `tenant_id` else NULL end) STORED,
  `generated_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `revoked_at` datetime DEFAULT NULL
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
(1, 'admin', 'admin@angelinasdormitory.test', '$2y$12$tY8XDLNfGYRIdPwlGBAiu.pLYU93bZxz.XRHDfz2.b1aH0hr.pGVO', 'admin', 'Angelina • Landlady', NULL, 1, 1),
(2, 'staff', 'staff@angelinasdormitory.test', '$2y$12$gB8aZsafas4/CIzBJEpBS.k1t6rG7uvfOFRk1PM1cvrvXyGodfDPS', 'staff', 'Staff', NULL, 1, 1),
(3, 'tenant', 'maria@example.com', '$2y$12$Z00OdbhOkxsV6yD0uo7wYenlGLWJ/WqLJdv/6AZRuJMoraoXn8Yni', 'tenant', 'Maria Santos', 1, 1, 0);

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
(3, 2, 'electricity', 64400),
(4, 2, 'water', 17000),
(5, 3, 'electricity', 58300),
(6, 3, 'water', 28600),
(7, 4, 'electricity', 67500),
(8, 4, 'water', 26200),
(9, 5, 'electricity', 55900),
(10, 5, 'water', 22800),
(11, 6, 'electricity', 56200),
(12, 6, 'water', 21800),
(13, 7, 'electricity', 76800),
(14, 7, 'water', 22900),
(15, 8, 'electricity', 70000),
(16, 8, 'water', 20900),
(17, 9, 'electricity', 68500),
(18, 9, 'water', 19200),
(19, 10, 'electricity', 69800),
(20, 10, 'water', 27100),
(21, 11, 'electricity', 73400),
(22, 11, 'water', 23100),
(23, 12, 'electricity', 57000),
(24, 12, 'water', 26700),
(25, 13, 'electricity', 74900),
(26, 13, 'water', 24900),
(27, 14, 'electricity', 79600),
(28, 14, 'water', 32500),
(29, 15, 'electricity', 94700),
(30, 15, 'water', 23600),
(31, 16, 'electricity', 75400),
(32, 16, 'water', 26400),
(33, 17, 'electricity', 74400),
(34, 17, 'water', 35000),
(35, 18, 'electricity', 88500),
(36, 18, 'water', 22100),
(37, 19, 'electricity', 74200),
(38, 19, 'water', 31800),
(39, 20, 'electricity', 80200),
(40, 20, 'water', 22500),
(41, 21, 'electricity', 83200),
(42, 21, 'water', 20800),
(43, 22, 'electricity', 80800),
(44, 22, 'water', 38000),
(45, 23, 'electricity', 76800),
(46, 23, 'water', 32800),
(47, 24, 'electricity', 82200),
(48, 24, 'water', 24500),
(49, 25, 'electricity', 80000),
(50, 25, 'water', 39400),
(51, 26, 'electricity', 75200),
(52, 26, 'water', 36900),
(53, 27, 'electricity', 79900),
(54, 27, 'water', 23800),
(55, 28, 'electricity', 71700),
(56, 28, 'water', 30700),
(57, 29, 'electricity', 79000),
(58, 29, 'water', 38900),
(59, 30, 'electricity', 90500),
(60, 30, 'water', 25500),
(61, 31, 'electricity', 76900),
(62, 31, 'water', 39600),
(63, 32, 'electricity', 73600),
(64, 32, 'water', 27200),
(65, 33, 'electricity', 94700),
(66, 33, 'water', 25100),
(67, 34, 'electricity', 78200),
(68, 34, 'water', 28900),
(69, 35, 'electricity', 82900),
(70, 35, 'water', 23300),
(71, 36, 'electricity', 81800),
(72, 36, 'water', 36700),
(73, 37, 'electricity', 93600),
(74, 37, 'water', 26300);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `advance_applications`
--
ALTER TABLE `advance_applications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_advance_application_payment` (`advance_payment_id`),
  ADD UNIQUE KEY `uq_advance_application_bill` (`billing_id`),
  ADD KEY `ix_advance_application_tenant` (`tenant_id`,`billing_id`),
  ADD KEY `applied_by` (`applied_by`),
  ADD KEY `voided_by` (`voided_by`);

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
-- Indexes for table `billing_utility_waivers`
--
ALTER TABLE `billing_utility_waivers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_billing_utility_waiver_bill` (`billing_id`),
  ADD KEY `ix_utility_waiver_tenant_period` (`tenant_id`,`period`),
  ADD KEY `applied_by` (`applied_by`),
  ADD KEY `reviewed_by` (`reviewed_by`);

--
-- Indexes for table `cash_payment_requests`
--
ALTER TABLE `cash_payment_requests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `request_key` (`request_key`),
  ADD UNIQUE KEY `payment_id` (`payment_id`),
  ADD KEY `ix_cash_payment_requests_status_id` (`status`,`id`),
  ADD KEY `tenant_id` (`tenant_id`),
  ADD KEY `billing_id` (`billing_id`),
  ADD KEY `reviewed_by` (`reviewed_by`);

--
-- Indexes for table `deposits`
--
ALTER TABLE `deposits`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_deposits_applied_billing_id` (`applied_billing_id`),
  ADD KEY `tenant_id` (`tenant_id`),
  ADD KEY `recorded_by` (`recorded_by`);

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
-- Indexes for table `move_out_requests`
--
ALTER TABLE `move_out_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ix_move_out_requests_tenant` (`tenant_id`,`status`,`id`),
  ADD KEY `ix_move_out_requests_status` (`status`,`approved_move_out_date`),
  ADD KEY `requested_by` (`requested_by`),
  ADD KEY `room_id` (`room_id`),
  ADD KEY `bed_id` (`bed_id`),
  ADD KEY `deposit_id` (`deposit_id`),
  ADD KEY `reviewed_by` (`reviewed_by`),
  ADD KEY `billing_id` (`billing_id`);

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
-- Indexes for table `password_reset_otps`
--
ALTER TABLE `password_reset_otps`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ix_password_reset_otps_user` (`user_id`,`created_at`),
  ADD KEY `ix_password_reset_otps_email` (`email`,`created_at`);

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
-- Indexes for table `tenant_qr_codes`
--
ALTER TABLE `tenant_qr_codes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_tenant_qr_token` (`token`),
  ADD UNIQUE KEY `uq_tenant_qr_active_tenant` (`active_tenant`),
  ADD KEY `ix_tenant_qr_tenant` (`tenant_id`,`id`),
  ADD KEY `generated_by` (`generated_by`);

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
-- AUTO_INCREMENT for table `advance_applications`
--
ALTER TABLE `advance_applications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `bed_spaces`
--
ALTER TABLE `bed_spaces`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `billing`
--
ALTER TABLE `billing`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT for table `billing_adjustments`
--
ALTER TABLE `billing_adjustments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `billing_utility_waivers`
--
ALTER TABLE `billing_utility_waivers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cash_payment_requests`
--
ALTER TABLE `cash_payment_requests`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `deposits`
--
ALTER TABLE `deposits`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `maintenance_requests`
--
ALTER TABLE `maintenance_requests`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `move_out_requests`
--
ALTER TABLE `move_out_requests`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `occupancy_scans`
--
ALTER TABLE `occupancy_scans`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `password_reset_otps`
--
ALTER TABLE `password_reset_otps`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `payment_submissions`
--
ALTER TABLE `payment_submissions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `rooms`
--
ALTER TABLE `rooms`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `tenants`
--
ALTER TABLE `tenants`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT for table `tenant_assignments`
--
ALTER TABLE `tenant_assignments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT for table `tenant_inquiries`
--
ALTER TABLE `tenant_inquiries`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tenant_qr_codes`
--
ALTER TABLE `tenant_qr_codes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `utility_charges`
--
ALTER TABLE `utility_charges`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=75;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `advance_applications`
--
ALTER TABLE `advance_applications`
  ADD CONSTRAINT `advance_applications_ibfk_1` FOREIGN KEY (`advance_payment_id`) REFERENCES `payments` (`id`),
  ADD CONSTRAINT `advance_applications_ibfk_2` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  ADD CONSTRAINT `advance_applications_ibfk_3` FOREIGN KEY (`billing_id`) REFERENCES `billing` (`id`),
  ADD CONSTRAINT `advance_applications_ibfk_4` FOREIGN KEY (`applied_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `advance_applications_ibfk_5` FOREIGN KEY (`voided_by`) REFERENCES `users` (`id`);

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
-- Constraints for table `billing_utility_waivers`
--
ALTER TABLE `billing_utility_waivers`
  ADD CONSTRAINT `billing_utility_waivers_ibfk_1` FOREIGN KEY (`billing_id`) REFERENCES `billing` (`id`),
  ADD CONSTRAINT `billing_utility_waivers_ibfk_2` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  ADD CONSTRAINT `billing_utility_waivers_ibfk_3` FOREIGN KEY (`applied_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `billing_utility_waivers_ibfk_4` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `cash_payment_requests`
--
ALTER TABLE `cash_payment_requests`
  ADD CONSTRAINT `cash_payment_requests_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  ADD CONSTRAINT `cash_payment_requests_ibfk_2` FOREIGN KEY (`billing_id`) REFERENCES `billing` (`id`),
  ADD CONSTRAINT `cash_payment_requests_ibfk_3` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`),
  ADD CONSTRAINT `cash_payment_requests_ibfk_4` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `deposits`
--
ALTER TABLE `deposits`
  ADD CONSTRAINT `deposits_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  ADD CONSTRAINT `deposits_ibfk_2` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_deposits_applied_billing` FOREIGN KEY (`applied_billing_id`) REFERENCES `billing` (`id`);

--
-- Constraints for table `maintenance_requests`
--
ALTER TABLE `maintenance_requests`
  ADD CONSTRAINT `maintenance_requests_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  ADD CONSTRAINT `maintenance_requests_ibfk_2` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`);

--
-- Constraints for table `move_out_requests`
--
ALTER TABLE `move_out_requests`
  ADD CONSTRAINT `move_out_requests_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  ADD CONSTRAINT `move_out_requests_ibfk_2` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `move_out_requests_ibfk_3` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`),
  ADD CONSTRAINT `move_out_requests_ibfk_4` FOREIGN KEY (`bed_id`) REFERENCES `bed_spaces` (`id`),
  ADD CONSTRAINT `move_out_requests_ibfk_5` FOREIGN KEY (`deposit_id`) REFERENCES `deposits` (`id`),
  ADD CONSTRAINT `move_out_requests_ibfk_6` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `move_out_requests_ibfk_7` FOREIGN KEY (`billing_id`) REFERENCES `billing` (`id`);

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
-- Constraints for table `password_reset_otps`
--
ALTER TABLE `password_reset_otps`
  ADD CONSTRAINT `password_reset_otps_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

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
-- Constraints for table `tenant_qr_codes`
--
ALTER TABLE `tenant_qr_codes`
  ADD CONSTRAINT `tenant_qr_codes_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`),
  ADD CONSTRAINT `tenant_qr_codes_ibfk_2` FOREIGN KEY (`generated_by`) REFERENCES `users` (`id`);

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
