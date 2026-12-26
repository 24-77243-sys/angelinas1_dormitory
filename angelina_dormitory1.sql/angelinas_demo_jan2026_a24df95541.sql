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
-- Database: `angelinas_demo_jan2026_a24df95541`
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
(1, NULL, 'System initialized', NULL, NULL, 'Initial rooms and clearly labeled demonstration tenant created.', '2026-12-03 19:53:05'),
(2, 1, 'Created simulated January 2026 billing and payments', 'billing', NULL, 'Demo-only data: 10 synthetic tenants; per-tenant utilities randomized within the specified occupancy bands; all bills paid; 4 of 12 payment transactions GCash and 8 Cash.', '2026-12-03 19:53:05');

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
(17, 5, 'Demo Bed 1'),
(18, 5, 'Demo Bed 2'),
(19, 5, 'Demo Bed 3'),
(20, 5, 'Demo Bed 4'),
(21, 6, 'Demo Bed 1'),
(22, 6, 'Demo Bed 2'),
(23, 6, 'Demo Bed 3'),
(24, 6, 'Demo Bed 4'),
(25, 6, 'Demo Bed 5'),
(26, 6, 'Demo Bed 6');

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
(1, 1, 1, '2026-12', '2026-12-15', '2026-12-31', 500000, 80000, 30000, 0, 610000, 0, 0, NULL, 1, '2026-12-03 19:53:05'),
(2, 2, 2, '2026-01', '2026-01-15', '2026-01-28', 450000, 77100, 19200, 0, 546300, 0, 0, NULL, 1, '2026-12-03 19:53:05'),
(3, 3, 3, '2026-01', '2026-01-15', '2026-01-28', 450000, 61200, 23700, 0, 534900, 0, 0, NULL, 1, '2026-12-03 19:53:05'),
(4, 4, 4, '2026-01', '2026-01-15', '2026-01-28', 450000, 64900, 21600, 0, 536500, 0, 0, NULL, 1, '2026-12-03 19:53:05'),
(5, 5, 5, '2026-01', '2026-01-15', '2026-01-28', 450000, 72800, 25500, 0, 548300, 0, 0, NULL, 1, '2026-12-03 19:53:05'),
(6, 6, 6, '2026-01', '2026-01-15', '2026-01-28', 500000, 78400, 28900, 0, 607300, 0, 0, NULL, 1, '2026-12-03 19:53:05'),
(7, 7, 7, '2026-01', '2026-01-15', '2026-01-28', 500000, 80300, 32700, 0, 613000, 0, 0, NULL, 1, '2026-12-03 19:53:05'),
(8, 8, 8, '2026-01', '2026-01-15', '2026-01-28', 500000, 80900, 24100, 0, 605000, 0, 0, NULL, 1, '2026-12-03 19:53:05'),
(9, 9, 9, '2026-01', '2026-01-15', '2026-01-28', 500000, 72900, 34300, 0, 607200, 0, 0, NULL, 1, '2026-12-03 19:53:05'),
(10, 10, 10, '2026-01', '2026-01-15', '2026-01-28', 500000, 75900, 39000, 0, 614900, 0, 0, NULL, 1, '2026-12-03 19:53:05'),
(11, 11, 11, '2026-01', '2026-01-15', '2026-01-28', 500000, 80700, 34500, 0, 615200, 0, 0, NULL, 1, '2026-12-03 19:53:05');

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
(1, 1, 500000, '2026-12-01', NULL, NULL, NULL, NULL, 0, NULL, 1, '2026-12-03 19:53:05');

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
(11, 2, 2, 546300, 'GCash', 'DEMO January 2026 Tenant 01', '2026-01-28', 'DEMO-JAN26-GCASH-01', 1, 'demo-jan2026-payment-01', 0, NULL, NULL, NULL, '2026-12-03 19:53:35'),
(12, 3, 3, 534900, 'Cash', 'DEMO January 2026 Tenant 02', '2026-01-22', 'DEMO-JAN26-CASH-02', 1, 'demo-jan2026-payment-02', 0, NULL, NULL, NULL, '2026-12-03 19:53:35'),
(13, 4, 4, 536500, 'Cash', 'DEMO January 2026 Tenant 03', '2026-01-30', 'DEMO-JAN26-CASH-03', 1, 'demo-jan2026-payment-03', 0, NULL, NULL, NULL, '2026-12-03 19:53:35'),
(14, 5, 5, 548300, 'Cash', 'DEMO January 2026 Tenant 04', '2026-01-21', 'DEMO-JAN26-CASH-04', 1, 'demo-jan2026-payment-04', 0, NULL, NULL, NULL, '2026-12-03 19:53:35'),
(15, 6, 6, 607300, 'Cash', 'DEMO January 2026 Tenant 05', '2026-01-24', 'DEMO-JAN26-CASH-05', 1, 'demo-jan2026-payment-05', 0, NULL, NULL, NULL, '2026-12-03 19:53:35'),
(16, 7, 7, 613000, 'Cash', 'DEMO January 2026 Tenant 06', '2026-01-23', 'DEMO-JAN26-CASH-06', 1, 'demo-jan2026-payment-06', 0, NULL, NULL, NULL, '2026-12-03 19:53:35'),
(17, 8, 8, 254100, 'GCash', 'DEMO January 2026 Tenant 07', '2026-01-22', 'DEMO-JAN26-GCASH-07', 1, 'demo-jan2026-payment-07', 350900, NULL, NULL, NULL, '2026-12-03 19:53:35'),
(18, 8, 8, 350900, 'Cash', 'DEMO January 2026 Tenant 07', '2026-01-30', 'DEMO-JAN26-CASH-08', 1, 'demo-jan2026-payment-08', 0, NULL, NULL, NULL, '2026-12-03 19:53:35'),
(19, 9, 9, 607200, 'GCash', 'DEMO January 2026 Tenant 08', '2026-01-24', 'DEMO-JAN26-GCASH-09', 1, 'demo-jan2026-payment-09', 0, NULL, NULL, NULL, '2026-12-03 19:53:35'),
(20, 10, 10, 307400, 'GCash', 'DEMO January 2026 Tenant 09', '2026-01-22', 'DEMO-JAN26-GCASH-10', 1, 'demo-jan2026-payment-10', 307500, NULL, NULL, NULL, '2026-12-03 19:53:35'),
(21, 10, 10, 307500, 'Cash', 'DEMO January 2026 Tenant 09', '2026-01-28', 'DEMO-JAN26-CASH-11', 1, 'demo-jan2026-payment-11', 0, NULL, NULL, NULL, '2026-12-03 19:53:35'),
(22, 11, 11, 615200, 'Cash', 'DEMO January 2026 Tenant 10', '2026-01-29', 'DEMO-JAN26-CASH-12', 1, 'demo-jan2026-payment-12', 0, NULL, NULL, NULL, '2026-12-03 19:53:35');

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
(4, '104', 2, 550000, 75000, 20000, 'active'),
(5, 'DEMO-JAN26-4P', 4, 450000, NULL, NULL, 'active'),
(6, 'DEMO-JAN26-6P', 6, 500000, NULL, NULL, 'active');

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
(1, 'Maria Santos (Demo)', 'maria@example.com', '0917 000 0000', 'active', '2026-12-01', NULL, NULL, '2026-12-03 19:53:05'),
(2, 'DEMO January 2026 Tenant 01', 'demo.jan2026.01@example.test', '000-000-0001', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:53:05'),
(3, 'DEMO January 2026 Tenant 02', 'demo.jan2026.02@example.test', '000-000-0002', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:53:05'),
(4, 'DEMO January 2026 Tenant 03', 'demo.jan2026.03@example.test', '000-000-0003', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:53:05'),
(5, 'DEMO January 2026 Tenant 04', 'demo.jan2026.04@example.test', '000-000-0004', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:53:05'),
(6, 'DEMO January 2026 Tenant 05', 'demo.jan2026.05@example.test', '000-000-0005', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:53:05'),
(7, 'DEMO January 2026 Tenant 06', 'demo.jan2026.06@example.test', '000-000-0006', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:53:05'),
(8, 'DEMO January 2026 Tenant 07', 'demo.jan2026.07@example.test', '000-000-0007', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:53:05'),
(9, 'DEMO January 2026 Tenant 08', 'demo.jan2026.08@example.test', '000-000-0008', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:53:05'),
(10, 'DEMO January 2026 Tenant 09', 'demo.jan2026.09@example.test', '000-000-0009', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:53:05'),
(11, 'DEMO January 2026 Tenant 10', 'demo.jan2026.10@example.test', '000-000-0010', 'active', '2025-12-01', NULL, NULL, '2026-12-03 19:53:05');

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
(1, 1, 5, '2026-12-01', NULL),
(2, 2, 17, '2025-12-01', NULL),
(3, 3, 18, '2025-12-01', NULL),
(4, 4, 19, '2025-12-01', NULL),
(5, 5, 20, '2025-12-01', NULL),
(6, 6, 21, '2025-12-01', NULL),
(7, 7, 22, '2025-12-01', NULL),
(8, 8, 23, '2025-12-01', NULL),
(9, 9, 24, '2025-12-01', NULL),
(10, 10, 25, '2025-12-01', NULL),
(11, 11, 26, '2025-12-01', NULL);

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
(1, 'admin', 'admin@angelinasdormitory.test', '$2y$12$pWcmPtc/VFwu8EGtrWMM1eR7gvOnQ7gM4SKcqAFDxw7xyP9HBTli2', 'admin', 'Angelina • Landlady', NULL, 1, 1),
(2, 'staff', 'staff@angelinasdormitory.test', '$2y$12$LTkor2Z3gxnSFABdu8YEJeY6dNDiYK1aVWEwKCdT5hRG3wS24ZKr2', 'staff', 'Staff', NULL, 1, 1),
(3, 'tenant', 'maria@example.com', '$2y$12$5wAiErqj4FhPaL/NkyZtl.e5dCNy/8V6Z9Bsv0nSUllh3jVG36vsG', 'tenant', 'Maria Santos', 1, 1, 0);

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
(3, 2, 'electricity', 77100),
(4, 2, 'water', 19200),
(5, 3, 'electricity', 61200),
(6, 3, 'water', 23700),
(7, 4, 'electricity', 64900),
(8, 4, 'water', 21600),
(9, 5, 'electricity', 72800),
(10, 5, 'water', 25500),
(11, 6, 'electricity', 78400),
(12, 6, 'water', 28900),
(13, 7, 'electricity', 80300),
(14, 7, 'water', 32700),
(15, 8, 'electricity', 80900),
(16, 8, 'water', 24100),
(17, 9, 'electricity', 72900),
(18, 9, 'water', 34300),
(19, 10, 'electricity', 75900),
(20, 10, 'water', 39000),
(21, 11, 'electricity', 80700),
(22, 11, 'water', 34500);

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
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `bed_spaces`
--
ALTER TABLE `bed_spaces`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `billing`
--
ALTER TABLE `billing`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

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
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `payment_submissions`
--
ALTER TABLE `payment_submissions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `rooms`
--
ALTER TABLE `rooms`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `tenants`
--
ALTER TABLE `tenants`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `tenant_assignments`
--
ALTER TABLE `tenant_assignments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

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
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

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
