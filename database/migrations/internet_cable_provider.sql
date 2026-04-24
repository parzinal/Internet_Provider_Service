-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Apr 14, 2026 at 12:59 PM
-- Server version: 8.4.3
-- PHP Version: 8.3.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `internet_cable_provider`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` int UNSIGNED DEFAULT NULL,
  `event_type` varchar(80) NOT NULL,
  `entity_type` varchar(80) NOT NULL,
  `entity_id` int UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` varchar(255) NOT NULL,
  `payload_json` json DEFAULT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `event_type`, `entity_type`, `entity_id`, `ip_address`, `user_agent`, `payload_json`, `created_at`) VALUES
(1, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.7920', '{\"email\": \"admin@local.test\"}', '2026-04-07 08:56:42'),
(2, NULL, 'auth.login_failed', 'user', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.7920', '{\"email\": \"admin@local.test\", \"reason\": \"not_found\"}', '2026-04-07 11:23:15'),
(3, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-07 11:28:18'),
(4, 1, 'auth.logout', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '[]', '2026-04-07 11:30:35'),
(5, NULL, 'auth.login_failed', 'user', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.7920', '{\"email\": \"admin@local.test\", \"reason\": \"not_found\"}', '2026-04-07 11:36:11'),
(6, NULL, 'auth.login_failed', 'user', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.7920', '{\"email\": \"admin@local.test\", \"reason\": \"not_found\"}', '2026-04-07 11:36:58'),
(7, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-07 11:44:38'),
(8, 1, 'auth.logout', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '[]', '2026-04-07 11:48:41'),
(9, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-07 11:49:33'),
(10, 1, 'auth.logout', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '[]', '2026-04-07 11:53:29'),
(11, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-07 12:23:50'),
(12, NULL, 'auth.login_failed', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.7920', '{\"reason\": \"wrong_password\"}', '2026-04-07 12:27:46'),
(13, NULL, 'auth.login_failed', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.7920', '{\"reason\": \"wrong_password\"}', '2026-04-07 12:27:54'),
(14, 1, 'auth.logout', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '[]', '2026-04-07 12:35:22'),
(15, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-07 13:26:08'),
(16, 1, 'subscriber.created', 'subscriber', 1, 'system', 'system', '{\"misc_fee\": 0, \"modem_cost\": 0, \"account_number\": \"SUB - 01\", \"extra_meter_charge\": 0}', '2026-04-07 13:34:55'),
(17, 1, 'subscriber.updated', 'subscriber', 1, 'system', 'system', '{\"account_number\": \"SUB - 01\"}', '2026-04-07 14:26:03'),
(18, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-07 15:02:39'),
(19, 1, 'subscriber.updated', 'subscriber', 1, 'system', 'system', '{\"account_number\": \"SUB - 01\"}', '2026-04-07 15:10:35'),
(20, 1, 'subscriber.updated', 'subscriber', 1, 'system', 'system', '{\"account_number\": \"SUB - 01\"}', '2026-04-07 15:10:42'),
(21, 1, 'billing.generated', 'bill', 1, 'system', 'system', '{\"due_date\": \"2026-04-15\", \"total_amount\": 400, \"billing_month\": \"2026-04\", \"subscriber_id\": 1}', '2026-04-07 15:12:33'),
(22, 1, 'subscriber.deleted', 'subscriber', 1, 'system', 'system', '{\"subscriber_id\": 1}', '2026-04-07 15:19:28'),
(23, 1, 'subscriber.created', 'subscriber', 2, 'system', 'system', '{\"misc_fee\": 0, \"modem_cost\": 0, \"account_number\": \"SUB - 01\", \"extra_meter_charge\": 0}', '2026-04-07 15:20:07'),
(24, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-08 00:13:14'),
(25, 1, 'auth.logout', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '[]', '2026-04-08 00:18:17'),
(26, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-08 08:29:59'),
(27, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-08 08:30:12'),
(28, 1, 'auth.logout', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '[]', '2026-04-08 08:34:02'),
(29, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-08 08:34:38'),
(30, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-08 08:37:35'),
(31, 1, 'billing.generated', 'bill', 2, 'system', 'system', '{\"due_date\": \"2026-04-07\", \"total_amount\": 320, \"billing_month\": \"2026-04\", \"subscriber_id\": 2, \"proration_factor\": 0.8}', '2026-04-08 09:30:54'),
(32, 1, 'payment.posted', 'payment', 1, 'system', 'system', '{\"bill_id\": 2, \"paid_at\": \"2026-04-08 00:00:00\", \"amount_paid\": 320, \"subscriber_id\": 2, \"payment_method\": \"cash\", \"reference_number\": \"1234567891011\", \"bill_status_after\": \"paid\"}', '2026-04-08 09:34:20'),
(33, 1, 'billing.adjusted', 'bill', 2, 'system', 'system', '{\"amount\": 500, \"description\": \"\", \"adjustment_type\": \"waive_penalty\", \"bill_status_after\": \"paid\", \"total_amount_after\": 320, \"penalty_amount_after\": 0}', '2026-04-08 09:40:29'),
(34, 1, 'subscriber.updated', 'subscriber', 2, 'system', 'system', '{\"account_number\": \"SUB - 01\"}', '2026-04-08 09:45:29'),
(35, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-08 10:30:40'),
(36, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-08 11:40:42'),
(37, 1, 'subscriber.deleted', 'subscriber', 2, 'system', 'system', '{\"subscriber_id\": 2}', '2026-04-08 12:16:15'),
(38, 1, 'plan.created', 'plan', 4, 'system', 'system', '{\"name\": \"Package 3\", \"is_active\": 1, \"monthly_fee\": 5000}', '2026-04-08 13:02:47'),
(39, 1, 'plan.updated', 'plan', 4, 'system', 'system', '{\"name\": \"Package 3\", \"is_active\": 1, \"monthly_fee\": 5000}', '2026-04-08 13:02:50'),
(40, 1, 'subscriber.created', 'subscriber', 3, 'system', 'system', '{\"id_type\": \"driver_license\", \"misc_fee\": 100, \"plan_name\": \"Package 2\", \"modem_cost\": 100, \"plan_amount\": 2500, \"account_number\": \"SUB - 01\", \"extra_meter_charge\": 0}', '2026-04-08 13:09:35'),
(41, 1, 'subscriber.status.updated', 'subscriber', 3, 'system', 'system', '{\"status\": \"disconnected\", \"subscriber_id\": 3}', '2026-04-08 13:27:42'),
(42, 1, 'subscriber.status.updated', 'subscriber', 3, 'system', 'system', '{\"status\": \"reactivated\", \"subscriber_id\": 3}', '2026-04-08 13:27:46'),
(43, 1, 'subscriber.status.updated', 'subscriber', 3, 'system', 'system', '{\"status\": \"terminated\", \"subscriber_id\": 3}', '2026-04-08 13:27:53'),
(44, 1, 'subscriber.status.updated', 'subscriber', 3, 'system', 'system', '{\"status\": \"active\", \"subscriber_id\": 3}', '2026-04-08 13:27:57'),
(45, 1, 'billing.generated', 'bill', 3, 'system', 'system', '{\"due_date\": \"2026-05-08\", \"total_amount\": 2700, \"billing_month\": \"2026-05\", \"subscriber_id\": 3, \"installation_total\": 200, \"is_first_billing_month\": true}', '2026-04-08 13:28:41'),
(46, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-08 13:41:31'),
(47, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-08 15:12:40'),
(48, 1, 'subscriber.created', 'subscriber', 4, 'system', 'system', '{\"id_type\": \"national_id\", \"misc_fee\": 0, \"plan_name\": \"Package 1\", \"modem_cost\": 0, \"plan_amount\": 1500, \"account_number\": \"SUB - 02\", \"extra_meter_charge\": 500}', '2026-04-08 15:22:22'),
(49, 1, 'billing.generated', 'bill', 4, 'system', 'system', '{\"due_date\": \"2026-05-08\", \"total_amount\": 2000, \"billing_month\": \"2026-05\", \"subscriber_id\": 4, \"installation_total\": 500, \"is_first_billing_month\": true}', '2026-04-08 15:33:20'),
(50, 1, 'billing.generated', 'bill', 5, 'system', 'system', '{\"due_date\": \"2026-06-08\", \"total_amount\": 2500, \"billing_month\": \"2026-06\", \"subscriber_id\": 3, \"installation_total\": 0, \"is_first_billing_month\": false}', '2026-04-08 15:36:40'),
(51, 1, 'billing.generated', 'bill', 6, 'system', 'system', '{\"due_date\": \"2026-06-08\", \"total_amount\": 1500, \"billing_month\": \"2026-06\", \"subscriber_id\": 4, \"installation_total\": 0, \"is_first_billing_month\": false}', '2026-04-08 15:36:40'),
(52, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-08 15:43:58'),
(53, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-09 12:27:16'),
(54, NULL, 'auth.login_failed', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"reason\": \"wrong_password\"}', '2026-04-09 12:37:16'),
(55, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-09 12:37:24'),
(56, 1, 'subscriber.type.promoted', 'subscriber', 4, 'system', 'system', '{\"promotion_rule\": \"first_monthly_bill_paid_after_activation\", \"billing_month_paid\": \"2026-05\", \"subscriber_type_to\": \"regular\", \"subscriber_type_from\": \"new_subscriber\"}', '2026-04-09 12:43:54'),
(57, 1, 'payment.posted', 'payment', 2, 'system', 'system', '{\"bill_id\": 4, \"or_number\": \"12345\", \"amount_paid\": 2000, \"subscriber_id\": 4, \"bill_status_after\": \"paid\"}', '2026-04-09 12:43:54'),
(58, 1, 'payment.posted', 'payment', 3, 'system', 'system', '{\"bill_id\": 6, \"or_number\": \"1\", \"amount_paid\": 1500, \"subscriber_id\": 4, \"bill_status_after\": \"paid\"}', '2026-04-09 12:45:14'),
(59, 1, 'work_order.created', 'work_order', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"issue_items\": [], \"service_date\": \"2026-04-09\", \"customer_name\": \"Kim Yamamoto\", \"service_cable_tv\": 0, \"service_internet\": 0}', '2026-04-09 13:04:39'),
(60, 1, 'subscriber.status.updated', 'subscriber', 3, 'system', 'system', '{\"status\": \"terminated\", \"subscriber_id\": 3}', '2026-04-09 14:17:29'),
(61, 1, 'subscriber.status.updated', 'subscriber', 3, 'system', 'system', '{\"status\": \"reactivated\", \"subscriber_id\": 3}', '2026-04-09 14:19:55'),
(62, 1, 'subscriber.status.updated', 'subscriber', 3, 'system', 'system', '{\"status\": \"terminated\", \"subscriber_id\": 3}', '2026-04-09 14:20:11'),
(63, 1, 'subscriber.status.updated', 'subscriber', 3, 'system', 'system', '{\"status\": \"reactivated\", \"subscriber_id\": 3}', '2026-04-09 14:34:31'),
(64, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-09 14:44:14'),
(65, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-09 14:48:02'),
(66, 1, 'subscriber.status.updated', 'subscriber', 3, 'system', 'system', '{\"status\": \"terminated\", \"subscriber_id\": 3}', '2026-04-09 15:41:45'),
(67, 1, 'subscriber.status.updated', 'subscriber', 3, 'system', 'system', '{\"status\": \"reactivated\", \"subscriber_id\": 3}', '2026-04-09 15:42:33'),
(68, 1, 'payment.posted', 'payment', 4, 'system', 'system', '{\"bill_id\": 3, \"or_number\": \"12345-2\", \"amount_paid\": 2700, \"payment_mode\": \"reactivation\", \"subscriber_id\": 3, \"bill_status_after\": \"paid\"}', '2026-04-09 16:23:05'),
(69, 1, 'payment.posted', 'payment', 5, 'system', 'system', '{\"bill_id\": 5, \"or_number\": \"12345-02\", \"amount_paid\": 2500, \"payment_mode\": \"reactivation\", \"subscriber_id\": 3, \"bill_status_after\": \"paid\"}', '2026-04-09 16:23:05'),
(70, 1, 'payment.posted', 'payment', 6, 'system', 'system', '{\"bill_id\": 5, \"or_number\": \"12345-RF\", \"amount_paid\": 250, \"payment_mode\": \"reactivation_fee\", \"subscriber_id\": 3, \"bill_status_after\": \"paid\"}', '2026-04-09 16:23:05'),
(71, 1, 'subscriber.reactivated', 'disconnection_event', 1, 'system', 'system', '{\"subscriber_id\": 3, \"required_total\": 5450, \"outstanding_total\": 5200, \"reactivation_fee_rate\": 10, \"reactivation_fee_amount\": 250}', '2026-04-09 16:23:05'),
(72, 1, 'billing.generated', 'bill', 7, 'system', 'system', '{\"due_date\": \"2026-07-08\", \"total_amount\": 2500, \"billing_month\": \"2026-07\", \"subscriber_id\": 3, \"installation_total\": 0, \"is_first_billing_month\": false}', '2026-04-09 16:42:51'),
(73, 1, 'billing.generated', 'bill', 8, 'system', 'system', '{\"due_date\": \"2026-07-08\", \"total_amount\": 1500, \"billing_month\": \"2026-07\", \"subscriber_id\": 4, \"installation_total\": 0, \"is_first_billing_month\": false}', '2026-04-09 16:42:51'),
(74, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-09 16:45:57'),
(75, 1, 'subscriber.status.updated', 'subscriber', 3, 'system', 'system', '{\"status\": \"for_reactivation\", \"subscriber_id\": 3}', '2026-04-09 16:46:20'),
(76, 1, 'subscriber.status.updated', 'subscriber', 3, 'system', 'system', '{\"status\": \"active\", \"subscriber_id\": 3}', '2026-04-09 17:09:55'),
(77, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-09 17:47:28'),
(78, 1, 'auth.logout', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '[]', '2026-04-09 17:50:03'),
(79, NULL, 'auth.login_failed', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"reason\": \"wrong_password\"}', '2026-04-09 18:01:11'),
(80, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-09 18:01:28'),
(81, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-09 21:11:40'),
(82, 1, 'subscriber.created', 'subscriber', 5, 'system', 'system', '{\"id_type\": \"national_id\", \"misc_fee\": 1500, \"plan_name\": \"100Mbps Package\", \"modem_cost\": 2500, \"plan_amount\": 2500, \"account_number\": \"SUB - 03\", \"extra_meter_charge\": 0}', '2026-04-09 21:21:58'),
(83, 1, 'subscriber.status.updated', 'subscriber', 4, 'system', 'system', '{\"status\": \"for_reactivation\", \"subscriber_id\": 4}', '2026-04-09 21:24:20'),
(84, 1, 'payment.posted', 'payment', 7, 'system', 'system', '{\"bill_id\": 8, \"or_number\": \"12345-3\", \"amount_paid\": 1500, \"payment_mode\": \"reactivation\", \"subscriber_id\": 4, \"bill_status_after\": \"paid\"}', '2026-04-09 21:25:50'),
(85, 1, 'payment.posted', 'payment', 8, 'system', 'system', '{\"bill_id\": 8, \"or_number\": \"12345-RF-2\", \"amount_paid\": 150, \"payment_mode\": \"reactivation_fee\", \"subscriber_id\": 4, \"bill_status_after\": \"paid\"}', '2026-04-09 21:25:50'),
(86, 1, 'subscriber.reactivated', 'disconnection_event', 2, 'system', 'system', '{\"subscriber_id\": 4, \"required_total\": 1650, \"outstanding_total\": 1500, \"reactivation_fee_rate\": 10, \"reactivation_fee_amount\": 150}', '2026-04-09 21:25:50'),
(87, 1, 'subscriber.status.updated', 'subscriber', 5, 'system', 'system', '{\"status\": \"terminated\", \"subscriber_id\": 5}', '2026-04-09 21:31:29'),
(88, 1, 'subscriber.status.updated', 'subscriber', 5, 'system', 'system', '{\"status\": \"active\", \"subscriber_id\": 5}', '2026-04-09 21:31:56'),
(89, 1, 'settings.backup.created', 'backup', NULL, 'system', 'system', '{\"path\": \"storage/exports/db_backups/backup_20260409_214652.sql\", \"file_name\": \"backup_20260409_214652.sql\", \"row_count\": 178, \"table_count\": 17}', '2026-04-09 21:46:52'),
(90, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-09 21:58:58'),
(91, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-10 09:23:18'),
(92, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-10 09:26:38'),
(93, 1, 'subscriber.status.updated', 'subscriber', 5, 'system', 'system', '{\"status\": \"for_reactivation\", \"subscriber_id\": 5}', '2026-04-10 10:11:00'),
(94, 1, 'subscriber.status.updated', 'subscriber', 3, 'system', 'system', '{\"status\": \"for_reactivation\", \"subscriber_id\": 3}', '2026-04-10 10:20:34'),
(95, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-10 11:23:48'),
(96, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-10 15:24:01'),
(97, 1, 'subscriber.status.updated', 'subscriber', 5, 'system', 'system', '{\"status\": \"terminated\", \"subscriber_id\": 5}', '2026-04-10 15:25:28'),
(98, 1, 'subscriber.status.updated', 'subscriber', 5, 'system', 'system', '{\"status\": \"for_reactivation\", \"subscriber_id\": 5}', '2026-04-10 15:31:18'),
(99, 1, 'subscriber.status.updated', 'subscriber', 5, 'system', 'system', '{\"status\": \"for_reactivation\", \"subscriber_id\": 5}', '2026-04-10 15:32:00'),
(100, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-13 14:18:38'),
(101, 1, 'payment.posted', 'payment', 9, 'system', 'system', '{\"bill_id\": 7, \"or_number\": \"12345-4\", \"amount_paid\": 2500, \"payment_mode\": \"reactivation\", \"subscriber_id\": 3, \"bill_status_after\": \"paid\"}', '2026-04-13 16:01:32'),
(102, 1, 'payment.posted', 'payment', 10, 'system', 'system', '{\"bill_id\": 7, \"or_number\": \"12345-RF-3\", \"amount_paid\": 250, \"payment_mode\": \"reactivation_fee\", \"subscriber_id\": 3, \"bill_status_after\": \"paid\"}', '2026-04-13 16:01:32'),
(103, 1, 'subscriber.reactivated', 'disconnection_event', 3, 'system', 'system', '{\"subscriber_id\": 3, \"required_total\": 2750, \"due_day_override\": 13, \"applied_plan_name\": \"100Mbps Package\", \"outstanding_total\": 2500, \"reactivation_fee_rate\": 10, \"reactivation_fee_amount\": 250}', '2026-04-13 16:01:32'),
(104, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-14 20:34:08'),
(105, 1, 'subscriber.status.updated', 'subscriber', 5, 'system', 'system', '{\"status\": \"for_reactivation\", \"subscriber_id\": 5}', '2026-04-14 20:36:20'),
(106, 1, 'subscriber.status.updated', 'subscriber', 4, 'system', 'system', '{\"status\": \"for_reactivation\", \"subscriber_id\": 4}', '2026-04-14 20:36:31'),
(107, 1, 'subscriber.status.updated', 'subscriber', 5, 'system', 'system', '{\"status\": \"active\", \"subscriber_id\": 5}', '2026-04-14 20:37:38'),
(108, 1, 'subscriber.status.updated', 'subscriber', 5, 'system', 'system', '{\"status\": \"for_reactivation\", \"subscriber_id\": 5}', '2026-04-14 20:37:40'),
(109, 1, 'auth.login_success', 'user', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '{\"email\": \"admin@gmail.com\"}', '2026-04-14 20:44:12'),
(110, 1, 'settings.backup.created', 'backup', NULL, 'system', 'system', '{\"path\": \"storage/exports/db_backups/backup_20260414_205832.sql\", \"file_name\": \"backup_20260414_205832.sql\", \"row_count\": 202, \"table_count\": 17}', '2026-04-14 20:58:32');

-- --------------------------------------------------------

--
-- Table structure for table `bills`
--

CREATE TABLE `bills` (
  `id` int UNSIGNED NOT NULL,
  `subscriber_id` int UNSIGNED NOT NULL,
  `billing_month` char(7) NOT NULL,
  `due_date` date NOT NULL,
  `status` enum('unpaid','partial','paid','void') NOT NULL DEFAULT 'unpaid',
  `total_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `penalty_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `generated_at` datetime NOT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `bills`
--

INSERT INTO `bills` (`id`, `subscriber_id`, `billing_month`, `due_date`, `status`, `total_amount`, `penalty_amount`, `generated_at`, `paid_at`, `created_at`, `updated_at`) VALUES
(3, 3, '2026-05', '2026-05-08', 'paid', 2700.00, 0.00, '2026-04-08 13:28:41', '2026-04-09 16:23:05', '2026-04-08 13:28:41', '2026-04-09 16:23:05'),
(4, 4, '2026-05', '2026-05-08', 'paid', 2000.00, 0.00, '2026-04-08 15:33:20', '2026-04-09 12:43:54', '2026-04-08 15:33:20', '2026-04-09 12:43:54'),
(5, 3, '2026-06', '2026-06-08', 'paid', 2500.00, 0.00, '2026-04-08 15:36:40', '2026-04-09 16:23:05', '2026-04-08 15:36:40', '2026-04-09 16:23:05'),
(6, 4, '2026-06', '2026-06-08', 'paid', 1500.00, 0.00, '2026-04-08 15:36:40', '2026-04-09 12:45:14', '2026-04-08 15:36:40', '2026-04-09 12:45:14'),
(7, 3, '2026-07', '2026-07-08', 'paid', 2500.00, 0.00, '2026-04-09 16:42:51', '2026-04-13 16:01:32', '2026-04-09 16:42:51', '2026-04-13 16:01:32'),
(8, 4, '2026-07', '2026-07-08', 'paid', 1500.00, 0.00, '2026-04-09 16:42:51', '2026-04-09 21:25:50', '2026-04-09 16:42:51', '2026-04-09 21:25:50');

-- --------------------------------------------------------

--
-- Table structure for table `bill_items`
--

CREATE TABLE `bill_items` (
  `id` int UNSIGNED NOT NULL,
  `bill_id` int UNSIGNED NOT NULL,
  `item_type` varchar(40) NOT NULL,
  `description` varchar(120) NOT NULL,
  `quantity` decimal(10,2) NOT NULL DEFAULT '1.00',
  `unit_price` decimal(10,2) NOT NULL,
  `line_total` decimal(10,2) NOT NULL,
  `metadata_json` json DEFAULT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `bill_items`
--

INSERT INTO `bill_items` (`id`, `bill_id`, `item_type`, `description`, `quantity`, `unit_price`, `line_total`, `metadata_json`, `created_at`) VALUES
(5, 3, 'service_package', 'Monthly Package Fee', 1.00, 2500.00, 2500.00, '{}', '2026-04-08 13:28:41'),
(6, 3, 'installation_modem', 'Installation Modem Charge', 1.00, 100.00, 100.00, '{}', '2026-04-08 13:28:41'),
(7, 3, 'installation_misc', 'Installation Misc Charge', 1.00, 100.00, 100.00, '{}', '2026-04-08 13:28:41'),
(8, 4, 'service_package', 'Monthly Package Fee', 1.00, 1500.00, 1500.00, '{}', '2026-04-08 15:33:20'),
(9, 4, 'installation_cable', 'Installation Cable Charge (Excess Meters)', 1.00, 500.00, 500.00, '{}', '2026-04-08 15:33:20'),
(10, 5, 'service_package', 'Monthly Package Fee', 1.00, 2500.00, 2500.00, '{}', '2026-04-08 15:36:40'),
(11, 6, 'service_package', 'Monthly Package Fee', 1.00, 1500.00, 1500.00, '{}', '2026-04-08 15:36:40'),
(12, 7, 'service_package', 'Monthly Package Fee', 1.00, 2500.00, 2500.00, '{}', '2026-04-09 16:42:51'),
(13, 8, 'service_package', 'Monthly Package Fee', 1.00, 1500.00, 1500.00, '{}', '2026-04-09 16:42:51');

-- --------------------------------------------------------

--
-- Table structure for table `disconnection_events`
--

CREATE TABLE `disconnection_events` (
  `id` int UNSIGNED NOT NULL,
  `subscriber_id` int UNSIGNED NOT NULL,
  `triggered_by` int UNSIGNED DEFAULT NULL,
  `bill_count_overdue` int UNSIGNED NOT NULL DEFAULT '0',
  `disconnected_at` datetime DEFAULT NULL,
  `reactivation_fee_rate` decimal(5,2) DEFAULT NULL,
  `reactivation_fee_amount` decimal(10,2) DEFAULT NULL,
  `reactivated_at` datetime DEFAULT NULL,
  `reactivated_by` int UNSIGNED DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `disconnection_events`
--

INSERT INTO `disconnection_events` (`id`, `subscriber_id`, `triggered_by`, `bill_count_overdue`, `disconnected_at`, `reactivation_fee_rate`, `reactivation_fee_amount`, `reactivated_at`, `reactivated_by`, `notes`, `created_at`) VALUES
(1, 3, NULL, 0, NULL, 10.00, 250.00, '2026-04-09 16:23:05', 1, 'Reactivated via Payments modal after full settlement + fee.', '2026-04-09 16:23:05'),
(2, 4, NULL, 0, NULL, 10.00, 150.00, '2026-04-09 21:25:50', 1, 'Reactivated via Payments modal after full settlement + fee.', '2026-04-09 21:25:50'),
(3, 3, NULL, 0, NULL, 10.00, 250.00, '2026-04-13 16:01:32', 1, 'Reactivated via Payments modal after full settlement + fee.', '2026-04-13 16:01:32');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int UNSIGNED NOT NULL,
  `bill_id` int UNSIGNED NOT NULL,
  `subscriber_id` int UNSIGNED NOT NULL,
  `amount_paid` decimal(10,2) NOT NULL,
  `paid_at` datetime NOT NULL,
  `or_number` varchar(40) NOT NULL,
  `received_by` int UNSIGNED NOT NULL,
  `status` enum('posted','voided') NOT NULL DEFAULT 'posted',
  `notes` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `bill_id`, `subscriber_id`, `amount_paid`, `paid_at`, `or_number`, `received_by`, `status`, `notes`, `created_at`) VALUES
(2, 4, 4, 2000.00, '2026-04-09 12:43:54', '12345', 1, 'posted', '', '2026-04-09 12:43:54'),
(3, 6, 4, 1500.00, '2026-04-09 12:45:14', '1', 1, 'posted', '', '2026-04-09 12:45:14'),
(4, 3, 3, 2700.00, '2026-04-09 16:23:05', '12345-2', 1, 'posted', 'Reactivation settlement payment', '2026-04-09 16:23:05'),
(5, 5, 3, 2500.00, '2026-04-09 16:23:05', '12345-02', 1, 'posted', 'Reactivation settlement payment', '2026-04-09 16:23:05'),
(6, 5, 3, 250.00, '2026-04-09 16:23:05', '12345-RF', 1, 'posted', 'Reactivation fee (10.00% of monthly bill)', '2026-04-09 16:23:05'),
(7, 8, 4, 1500.00, '2026-04-09 21:25:50', '12345-3', 1, 'posted', 'Reactivation settlement payment', '2026-04-09 21:25:50'),
(8, 8, 4, 150.00, '2026-04-09 21:25:50', '12345-RF-2', 1, 'posted', 'Reactivation fee (10.00% of monthly bill)', '2026-04-09 21:25:50'),
(9, 7, 3, 2500.00, '2026-04-13 16:01:32', '12345-4', 1, 'posted', 'Reactivation settlement payment', '2026-04-13 16:01:32'),
(10, 7, 3, 250.00, '2026-04-13 16:01:32', '12345-RF-3', 1, 'posted', 'Reactivation fee (10.00% of monthly bill)', '2026-04-13 16:01:32');

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `id` int UNSIGNED NOT NULL,
  `name` varchar(80) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `permissions`
--

INSERT INTO `permissions` (`id`, `name`, `description`, `created_at`, `updated_at`) VALUES
(1, 'dashboard.view', 'View dashboard', '2026-04-07 08:54:35', '2026-04-07 08:54:35'),
(2, 'users.manage', 'Manage users and roles', '2026-04-07 08:54:35', '2026-04-07 08:54:35'),
(3, 'subscribers.view', 'View subscribers', '2026-04-07 08:54:35', '2026-04-07 08:54:35'),
(4, 'subscribers.create', 'Create subscribers', '2026-04-07 08:54:35', '2026-04-07 08:54:35'),
(5, 'subscribers.update', 'Update subscribers', '2026-04-07 08:54:35', '2026-04-07 08:54:35'),
(6, 'billing.generate', 'Generate monthly billing', '2026-04-07 08:54:35', '2026-04-07 08:54:35'),
(7, 'billing.view', 'View bills', '2026-04-07 08:54:35', '2026-04-07 08:54:35'),
(8, 'payments.post', 'Post payments', '2026-04-07 08:54:35', '2026-04-07 08:54:35'),
(9, 'payments.audit', 'Audit payments', '2026-04-07 08:54:35', '2026-04-07 08:54:35'),
(10, 'reports.view', 'View and print reports', '2026-04-07 08:54:35', '2026-04-07 08:54:35'),
(11, 'disconnections.run', 'Run disconnection checks', '2026-04-07 08:54:35', '2026-04-07 08:54:35'),
(12, 'reactivations.process', 'Process reactivations', '2026-04-07 08:54:35', '2026-04-07 08:54:35');

-- --------------------------------------------------------

--
-- Table structure for table `plans`
--

CREATE TABLE `plans` (
  `id` int UNSIGNED NOT NULL,
  `name` varchar(80) NOT NULL,
  `monthly_fee` decimal(10,2) NOT NULL,
  `description` varchar(160) NOT NULL DEFAULT '',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `display_order` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `plans`
--

INSERT INTO `plans` (`id`, `name`, `monthly_fee`, `description`, `is_active`, `display_order`, `created_at`, `updated_at`) VALUES
(1, 'Cable TV Only', 250.00, 'Cable TV only. Install free or 550 regular. Fiber-to-RF converter 100. Free accessories. 50m free fiber, 10/m excess.', 1, 3, '2026-04-08 12:27:59', '2026-04-09 14:01:36'),
(2, '50Mbps Package', 1500.00, 'Internet + Cable TV 50Mbps. Install free or 1500 regular. ONU/Modem 2500. Free accessories. 50m free fiber, 10/m excess.', 1, 2, '2026-04-08 12:27:59', '2026-04-09 14:01:36'),
(3, '100Mbps Package', 2500.00, 'Internet + Cable TV 100Mbps. Install free or 1500 regular. ONU/Modem 2500. Free accessories. 50m free fiber, 10/m excess.', 1, 1, '2026-04-08 12:27:59', '2026-04-09 14:01:36'),
(4, 'Package 3', 5000.00, 'Internet 200 Mbps with cable', 1, 4, '2026-04-08 13:02:47', '2026-04-08 13:04:26');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int UNSIGNED NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`, `description`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'Full system control', '2026-04-07 08:54:35', '2026-04-07 08:54:35'),
(2, 'supervisor', 'Collections validation and auditing', '2026-04-07 08:54:35', '2026-04-07 08:54:35'),
(3, 'front_desk', 'Subscriber inquiry and registration', '2026-04-07 08:54:35', '2026-04-07 08:54:35');

-- --------------------------------------------------------

--
-- Table structure for table `role_permissions`
--

CREATE TABLE `role_permissions` (
  `role_id` int UNSIGNED NOT NULL,
  `permission_id` int UNSIGNED NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `role_permissions`
--

INSERT INTO `role_permissions` (`role_id`, `permission_id`, `created_at`) VALUES
(1, 1, '2026-04-07 08:54:35'),
(1, 2, '2026-04-07 08:54:35'),
(1, 3, '2026-04-07 08:54:35'),
(1, 4, '2026-04-07 08:54:35'),
(1, 5, '2026-04-07 08:54:35'),
(1, 6, '2026-04-07 08:54:35'),
(1, 7, '2026-04-07 08:54:35'),
(1, 8, '2026-04-07 08:54:35'),
(1, 9, '2026-04-07 08:54:35'),
(1, 10, '2026-04-07 08:54:35'),
(1, 11, '2026-04-07 08:54:35'),
(1, 12, '2026-04-07 08:54:35'),
(2, 1, '2026-04-07 08:54:35'),
(2, 3, '2026-04-07 08:54:35'),
(2, 7, '2026-04-07 08:54:35'),
(2, 8, '2026-04-07 08:54:35'),
(2, 9, '2026-04-07 08:54:35'),
(2, 10, '2026-04-07 08:54:35'),
(2, 12, '2026-04-07 08:54:35'),
(3, 1, '2026-04-07 08:54:35'),
(3, 3, '2026-04-07 08:54:35'),
(3, 4, '2026-04-07 08:54:35');

-- --------------------------------------------------------

--
-- Table structure for table `schema_migrations`
--

CREATE TABLE `schema_migrations` (
  `id` int UNSIGNED NOT NULL,
  `version` varchar(255) NOT NULL,
  `executed_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `schema_migrations`
--

INSERT INTO `schema_migrations` (`id`, `version`, `executed_at`) VALUES
(1, '001_initial_schema.sql', '2026-04-07 08:54:35'),
(2, '002_subscriber_type.sql', '2026-04-08 09:00:20'),
(3, '003_subscriber_plan_and_id.sql', '2026-04-08 09:18:31'),
(4, '004_plans.sql', '2026-04-08 12:27:59'),
(5, '005_subscriber_status_terminated.sql', '2026-04-08 13:16:50'),
(6, '006_work_orders.sql', '2026-04-09 12:59:16'),
(7, '007_plan_package_profiles.sql', '2026-04-09 14:01:36'),
(8, '006_subscriber_status_for_reactivation.sql', '2026-04-09 16:18:11');

-- --------------------------------------------------------

--
-- Table structure for table `schema_seeders`
--

CREATE TABLE `schema_seeders` (
  `id` int UNSIGNED NOT NULL,
  `version` varchar(255) NOT NULL,
  `executed_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `schema_seeders`
--

INSERT INTO `schema_seeders` (`id`, `version`, `executed_at`) VALUES
(1, '001_roles_permissions.sql', '2026-04-07 08:54:35'),
(2, '002_admin_user.sql', '2026-04-07 08:54:35');

-- --------------------------------------------------------

--
-- Table structure for table `subscribers`
--

CREATE TABLE `subscribers` (
  `id` int UNSIGNED NOT NULL,
  `account_number` varchar(40) NOT NULL,
  `first_name` varchar(60) NOT NULL,
  `last_name` varchar(60) NOT NULL,
  `middle_name` varchar(60) DEFAULT NULL,
  `status` enum('active','for_reactivation','terminated') NOT NULL DEFAULT 'active',
  `subscriber_type` enum('new_subscriber','regular') NOT NULL DEFAULT 'new_subscriber',
  `plan_name` varchar(80) NOT NULL DEFAULT '',
  `id_type` varchar(40) NOT NULL DEFAULT 'other',
  `id_photo_path` varchar(255) DEFAULT NULL,
  `contact_number_enc` text,
  `email_enc` text,
  `address_enc` text,
  `activated_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `subscribers`
--

INSERT INTO `subscribers` (`id`, `account_number`, `first_name`, `last_name`, `middle_name`, `status`, `subscriber_type`, `plan_name`, `id_type`, `id_photo_path`, `contact_number_enc`, `email_enc`, `address_enc`, `activated_at`, `created_at`, `updated_at`) VALUES
(3, 'SUB - 01', 'Kim', 'Yamamoto', 'c', 'active', 'new_subscriber', '100Mbps Package', 'driver_license', 'storage/uploads/id_photos/id_20260408_130935_5971be1b12028528.png', 'qfTluGwBepNNnzVOZcngiyi+h2nbXyYFGqUGCePkEq5ejmf621cr', 'gwx4bb/AMkTqxk7LSFkMS1ongHGt5sxMSkEfjQVZTrXwEddQpfFRuz6uBoB0N+Ccp2E=', '5jVow4fI/YQiQhA1RjKI7qc9N/+TXL75SijfTeo+e4+G5F7kbolSXwr/SF2w5Jn/SbXG11vD6Pk=', '2026-04-08 13:09:35', '2026-04-08 13:09:35', '2026-04-13 16:01:32'),
(4, 'SUB - 02', 'John Jared', 'Bueta', 'M.', 'for_reactivation', 'regular', 'Package 1', 'national_id', 'storage/uploads/id_photos/id_20260408_152222_4af2509502b1dbf5.jpg', 'THrjwrS8A6l60cRWgHBqHmV9EkiVQT0Uso8iwICpjSYve+DTKqDO', '7S7gvecG3XO3iOdH7BpV7DFiQYEX9e0MP+EJE0VkXbpkyronCzVDu4aK', 'FT6aUjh2kbxvARM7a05+12MSVx1UWKpXx1Bh1VVL7KcaCRFzxQeRGgqJ3NvqCVnCut1Q7L0FKNs=', '2026-04-08 15:22:22', '2026-04-08 15:22:22', '2026-04-14 20:36:31'),
(5, 'SUB - 03', 'Jared', 'Reyes', 'M.', 'for_reactivation', 'new_subscriber', '100Mbps Package', 'national_id', 'storage/uploads/id_photos/id_20260409_212158_508cbe7901c05318.jpg', 'R4n2PYus292nHCwd3CUhfgz672C6ytqOlatAITAeB0xxY7WIOfdO', 'Q15Bp+Br6TSBdmZUduyJfwTkfrwIjrl2LCx04mQzYN8EA008oiZkGU463q+qepo4', 'aeDvwqsQ02Np1ZQ33ElexKtwYls8pb9jUnYOFASsQRCCGSGbX/eOV12jgilP7H067IS3fbySkZg=', '2026-04-09 21:21:58', '2026-04-09 21:21:58', '2026-04-14 20:37:40');

-- --------------------------------------------------------

--
-- Table structure for table `subscriptions`
--

CREATE TABLE `subscriptions` (
  `id` int UNSIGNED NOT NULL,
  `subscriber_id` int UNSIGNED NOT NULL,
  `cable_fee` decimal(10,2) NOT NULL DEFAULT '150.00',
  `internet_fee` decimal(10,2) NOT NULL DEFAULT '250.00',
  `free_cable_meters` decimal(10,2) NOT NULL DEFAULT '50.00',
  `total_cable_meters` decimal(10,2) NOT NULL DEFAULT '0.00',
  `extra_meter_rate` decimal(10,2) NOT NULL DEFAULT '15.00',
  `modem_cost` decimal(10,2) NOT NULL DEFAULT '0.00',
  `misc_fee` decimal(10,2) NOT NULL DEFAULT '0.00',
  `due_day_override` tinyint UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `subscriptions`
--

INSERT INTO `subscriptions` (`id`, `subscriber_id`, `cable_fee`, `internet_fee`, `free_cable_meters`, `total_cable_meters`, `extra_meter_rate`, `modem_cost`, `misc_fee`, `due_day_override`, `created_at`, `updated_at`) VALUES
(3, 3, 0.00, 2500.00, 50.00, 50.00, 15.00, 100.00, 100.00, 13, '2026-04-08 13:09:35', '2026-04-13 16:01:32'),
(4, 4, 500.00, 1500.00, 50.00, 100.00, 10.00, 0.00, 0.00, 8, '2026-04-08 15:22:22', '2026-04-08 15:22:22'),
(5, 5, 0.00, 2500.00, 50.00, 50.00, 10.00, 2500.00, 1500.00, 8, '2026-04-09 21:21:58', '2026-04-09 21:21:58');

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int UNSIGNED NOT NULL,
  `setting_key` varchar(80) NOT NULL,
  `setting_value` varchar(255) NOT NULL,
  `updated_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`, `updated_by`, `created_at`, `updated_at`) VALUES
(1, 'billing.default_due_day', '15', NULL, '2026-04-07 08:54:35', '2026-04-07 08:54:35'),
(2, 'billing.default_free_cable_meters', '50', NULL, '2026-04-07 08:54:35', '2026-04-07 08:54:35'),
(3, 'billing.default_extra_meter_rate', '15', NULL, '2026-04-07 08:54:35', '2026-04-07 08:54:35'),
(4, 'billing.default_cable_fee', '150', NULL, '2026-04-07 08:54:35', '2026-04-07 08:54:35'),
(5, 'billing.default_internet_fee', '250', NULL, '2026-04-07 08:54:35', '2026-04-07 08:54:35'),
(6, 'billing.default_reactivation_percentage', '10', NULL, '2026-04-07 08:54:35', '2026-04-07 08:54:35');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int UNSIGNED NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `email` varchar(120) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `failed_attempts` int UNSIGNED NOT NULL DEFAULT '0',
  `locked_until` datetime DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `is_active`, `failed_attempts`, `locked_until`, `last_login_at`, `created_at`, `updated_at`) VALUES
(1, 'System Admin', 'admin@gmail.com', '$2y$12$HyE1guh446UpQuK4vxfCkuHebwcTz10X7lc34lVxG0/a2Hq1q406O', 1, 0, NULL, '2026-04-14 20:44:12', '2026-04-07 08:54:35', '2026-04-14 20:44:12');

-- --------------------------------------------------------

--
-- Table structure for table `user_roles`
--

CREATE TABLE `user_roles` (
  `user_id` int UNSIGNED NOT NULL,
  `role_id` int UNSIGNED NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `user_roles`
--

INSERT INTO `user_roles` (`user_id`, `role_id`, `created_at`) VALUES
(1, 1, '2026-04-07 08:54:35');

-- --------------------------------------------------------

--
-- Table structure for table `work_orders`
--

CREATE TABLE `work_orders` (
  `id` int UNSIGNED NOT NULL,
  `customer_name` varchar(160) NOT NULL,
  `customer_address` varchar(255) NOT NULL DEFAULT '',
  `customer_phone` varchar(60) NOT NULL DEFAULT '',
  `service_date` date NOT NULL,
  `service_cable_tv` tinyint(1) NOT NULL DEFAULT '0',
  `service_internet` tinyint(1) NOT NULL DEFAULT '0',
  `issue_items_json` json NOT NULL,
  `subscriber_signature_name` varchar(160) NOT NULL DEFAULT '',
  `amount_paid` varchar(60) NOT NULL DEFAULT '',
  `sketch_notes` text,
  `technician_name` varchar(160) NOT NULL DEFAULT '',
  `created_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `work_orders`
--

INSERT INTO `work_orders` (`id`, `customer_name`, `customer_address`, `customer_phone`, `service_date`, `service_cable_tv`, `service_internet`, `issue_items_json`, `subscriber_signature_name`, `amount_paid`, `sketch_notes`, `technician_name`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'Kim Yamamoto', '', '', '2026-04-09', 0, 0, '[]', '', '', '', '', 1, '2026-04-09 13:04:39', '2026-04-09 13:04:39');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_audit_logs_user` (`user_id`),
  ADD KEY `idx_audit_event_time` (`event_type`,`created_at`),
  ADD KEY `idx_audit_entity` (`entity_type`,`entity_id`);

--
-- Indexes for table `bills`
--
ALTER TABLE `bills`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_bills_subscriber_month` (`subscriber_id`,`billing_month`),
  ADD KEY `idx_bills_status_due` (`status`,`due_date`),
  ADD KEY `idx_bills_month` (`billing_month`);

--
-- Indexes for table `bill_items`
--
ALTER TABLE `bill_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_bill_items_bill` (`bill_id`);

--
-- Indexes for table `disconnection_events`
--
ALTER TABLE `disconnection_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_disconnection_triggered_by` (`triggered_by`),
  ADD KEY `fk_disconnection_reactivated_by` (`reactivated_by`),
  ADD KEY `idx_disconnection_subscriber` (`subscriber_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `or_number` (`or_number`),
  ADD KEY `fk_payments_bill` (`bill_id`),
  ADD KEY `fk_payments_subscriber` (`subscriber_id`),
  ADD KEY `fk_payments_received_by` (`received_by`),
  ADD KEY `idx_payments_date_status` (`paid_at`,`status`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `plans`
--
ALTER TABLE `plans`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_plans_name` (`name`),
  ADD KEY `idx_plans_active_order` (`is_active`,`display_order`,`id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD PRIMARY KEY (`role_id`,`permission_id`),
  ADD KEY `fk_role_permissions_permission` (`permission_id`);

--
-- Indexes for table `schema_migrations`
--
ALTER TABLE `schema_migrations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `version` (`version`);

--
-- Indexes for table `schema_seeders`
--
ALTER TABLE `schema_seeders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `version` (`version`);

--
-- Indexes for table `subscribers`
--
ALTER TABLE `subscribers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `account_number` (`account_number`),
  ADD KEY `idx_subscribers_status` (`status`),
  ADD KEY `idx_subscribers_name` (`last_name`,`first_name`),
  ADD KEY `idx_subscribers_type` (`subscriber_type`),
  ADD KEY `idx_subscribers_plan_name` (`plan_name`),
  ADD KEY `idx_subscribers_id_type` (`id_type`);

--
-- Indexes for table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `subscriber_id` (`subscriber_id`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`),
  ADD KEY `fk_system_settings_user` (`updated_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_users_active` (`is_active`),
  ADD KEY `idx_users_locked_until` (`locked_until`);

--
-- Indexes for table `user_roles`
--
ALTER TABLE `user_roles`
  ADD PRIMARY KEY (`user_id`,`role_id`),
  ADD KEY `fk_user_roles_role` (`role_id`);

--
-- Indexes for table `work_orders`
--
ALTER TABLE `work_orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_work_orders_created_by` (`created_by`),
  ADD KEY `idx_work_orders_created_at` (`created_at`),
  ADD KEY `idx_work_orders_service_date` (`service_date`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=111;

--
-- AUTO_INCREMENT for table `bills`
--
ALTER TABLE `bills`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `bill_items`
--
ALTER TABLE `bill_items`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `disconnection_events`
--
ALTER TABLE `disconnection_events`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `plans`
--
ALTER TABLE `plans`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `schema_migrations`
--
ALTER TABLE `schema_migrations`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `schema_seeders`
--
ALTER TABLE `schema_seeders`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `subscribers`
--
ALTER TABLE `subscribers`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `subscriptions`
--
ALTER TABLE `subscriptions`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `work_orders`
--
ALTER TABLE `work_orders`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `fk_audit_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `bills`
--
ALTER TABLE `bills`
  ADD CONSTRAINT `fk_bills_subscriber` FOREIGN KEY (`subscriber_id`) REFERENCES `subscribers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `bill_items`
--
ALTER TABLE `bill_items`
  ADD CONSTRAINT `fk_bill_items_bill` FOREIGN KEY (`bill_id`) REFERENCES `bills` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `disconnection_events`
--
ALTER TABLE `disconnection_events`
  ADD CONSTRAINT `fk_disconnection_reactivated_by` FOREIGN KEY (`reactivated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_disconnection_subscriber` FOREIGN KEY (`subscriber_id`) REFERENCES `subscribers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_disconnection_triggered_by` FOREIGN KEY (`triggered_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_bill` FOREIGN KEY (`bill_id`) REFERENCES `bills` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_payments_received_by` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_payments_subscriber` FOREIGN KEY (`subscriber_id`) REFERENCES `subscribers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD CONSTRAINT `fk_role_permissions_permission` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_role_permissions_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD CONSTRAINT `fk_subscriptions_subscriber` FOREIGN KEY (`subscriber_id`) REFERENCES `subscribers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD CONSTRAINT `fk_system_settings_user` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `user_roles`
--
ALTER TABLE `user_roles`
  ADD CONSTRAINT `fk_user_roles_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_user_roles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `work_orders`
--
ALTER TABLE `work_orders`
  ADD CONSTRAINT `fk_work_orders_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
