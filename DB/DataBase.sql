-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               8.4.3 - MySQL Community Server - GPL
-- Server OS:                    Win64
-- HeidiSQL Version:             12.8.0.6908
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Dumping database structure for xau2
CREATE DATABASE IF NOT EXISTS `xau2` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;
USE `xau2`;

-- Dumping structure for table xau2.accounts
CREATE TABLE IF NOT EXISTS `accounts` (
  `AccountID` int NOT NULL AUTO_INCREMENT,
  `is_group` tinyint(1) NOT NULL DEFAULT '0',
  `AccountName` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ParentAccountID` int DEFAULT NULL,
  `AccountType` enum('Customer','Supplier','Cashbox','Expense','Revenue','Asset','Liability','Equity') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `PhoneNumber` varchar(25) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `Address` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `Notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `IsActive` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`AccountID`),
  KEY `idx_parent_account` (`ParentAccountID`),
  KEY `accounts_is_group_index` (`is_group`),
  KEY `idx_accounts_parent` (`ParentAccountID`),
  CONSTRAINT `fk_accounts_parent` FOREIGN KEY (`ParentAccountID`) REFERENCES `accounts` (`AccountID`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=569 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau2.accounts: ~64 rows (approximately)
INSERT INTO `accounts` (`AccountID`, `is_group`, `AccountName`, `ParentAccountID`, `AccountType`, `PhoneNumber`, `Address`, `Notes`, `IsActive`) VALUES
	(1, 1, 'شجرة الحسابات', NULL, 'Asset', NULL, NULL, NULL, 1),
	(2, 1, 'الأصول', 1, 'Asset', NULL, NULL, NULL, 1),
	(3, 1, 'الخصوم', 1, 'Liability', NULL, NULL, NULL, 1),
	(4, 1, 'المصروفات', 1, 'Expense', NULL, NULL, NULL, 1),
	(5, 1, 'الإيرادات', 1, 'Revenue', NULL, NULL, NULL, 1),
	(100, 1, 'الأصول الثابتة', 2, 'Asset', NULL, NULL, NULL, 1),
	(101, 0, 'أثاث', 100, 'Asset', NULL, NULL, NULL, 1),
	(102, 0, 'أجهزة ومعدات', 100, 'Asset', NULL, NULL, NULL, 1),
	(103, 0, 'وسائل النقل', 100, 'Asset', NULL, NULL, NULL, 1),
	(104, 0, 'مباني', 100, 'Asset', NULL, NULL, NULL, 1),
	(105, 0, 'أراضي', 100, 'Asset', NULL, NULL, NULL, 1),
	(110, 1, 'الأصول المتداولة', 2, 'Asset', NULL, NULL, NULL, 1),
	(111, 1, 'الخزينة', 110, 'Asset', NULL, NULL, NULL, 1),
	(115, 1, 'البنك', 110, 'Asset', NULL, NULL, NULL, 1),
	(120, 1, 'المخزون', 110, 'Asset', NULL, NULL, NULL, 1),
	(121, 0, 'مخزون الذهب الجديد', 120, 'Asset', NULL, NULL, NULL, 1),
	(122, 0, 'مخزون الذهب الكسر (المستعمل)', 120, 'Asset', NULL, NULL, NULL, 1),
	(130, 1, 'المدينون', 110, 'Asset', NULL, NULL, NULL, 1),
	(131, 1, 'العملاء', 130, 'Customer', NULL, NULL, NULL, 1),
	(140, 0, 'عهد الموظفين', 110, 'Asset', NULL, NULL, NULL, 1),
	(150, 0, 'أوراق القبض', 110, 'Asset', NULL, NULL, NULL, 1),
	(200, 1, 'الخصوم المتداولة', 3, 'Liability', NULL, NULL, NULL, 1),
	(201, 1, 'الدائنون', 200, 'Liability', NULL, NULL, NULL, 1),
	(202, 1, 'الموردون', 201, 'Supplier', NULL, NULL, NULL, 1),
	(205, 0, 'أوراق الدفع', 200, 'Liability', NULL, NULL, NULL, 1),
	(210, 0, 'أرصدة افتتاحية دائنة', 200, 'Liability', NULL, NULL, NULL, 1),
	(220, 0, 'الخصوم طويلة الأجل', 3, 'Liability', NULL, NULL, NULL, 1),
	(300, 0, 'رأس المال وحقوق الملكية', 1, 'Equity', NULL, NULL, NULL, 1),
	(301, 0, 'رأس المال', 300, 'Equity', NULL, NULL, NULL, 1),
	(302, 0, 'أرباح وخسائر مرحلة', 300, 'Equity', NULL, NULL, NULL, 1),
	(400, 1, 'إيرادات المبيعات', 5, 'Revenue', NULL, NULL, NULL, 1),
	(401, 0, 'مبيعات الذهب والمصنعية', 400, 'Revenue', NULL, NULL, NULL, 1),
	(402, 0, 'مردودات المبيعات', 400, 'Revenue', NULL, NULL, NULL, 1),
	(410, 1, 'إيرادات أخرى', 5, 'Revenue', NULL, NULL, NULL, 1),
	(411, 0, 'أرباح بيع وشراء العملات', 410, 'Revenue', NULL, NULL, NULL, 1),
	(412, 0, 'إيرادات صيانة وتصليح', 410, 'Revenue', NULL, NULL, NULL, 1),
	(500, 1, 'تكلفة المبيعات', 4, 'Expense', NULL, NULL, NULL, 1),
	(501, 0, 'تكلفة الذهب المباع', 500, 'Expense', NULL, NULL, NULL, 1),
	(502, 0, 'شحن مشتريات', 500, 'Expense', NULL, NULL, NULL, 1),
	(503, 0, 'خصم مسموح به', 500, 'Expense', NULL, NULL, NULL, 1),
	(510, 1, 'مصروفات إدارية وعمومية', 4, 'Expense', NULL, NULL, NULL, 1),
	(511, 0, 'إيجار', 510, 'Expense', NULL, NULL, NULL, 1),
	(512, 0, 'كهرباء', 510, 'Expense', NULL, NULL, NULL, 1),
	(513, 0, 'هاتف وانترنت', 510, 'Expense', NULL, NULL, NULL, 1),
	(514, 0, 'صيانة', 510, 'Expense', NULL, NULL, NULL, 1),
	(515, 0, 'مياه', 510, 'Expense', NULL, NULL, NULL, 1),
	(520, 0, 'مصاريف حكومية', 4, 'Expense', NULL, NULL, NULL, 1),
	(530, 0, 'مصروفات الإهلاك', 4, 'Expense', NULL, NULL, NULL, 1),
	(540, 1, 'مصروفات أخرى', 4, 'Expense', NULL, NULL, NULL, 1),
	(541, 0, 'الديون المعدومة', 540, 'Expense', NULL, NULL, NULL, 1),
	(542, 0, 'عجز وزيادة المخزون', 540, 'Expense', NULL, NULL, NULL, 1),
	(543, 0, 'خسائر فروقات العملة', 540, 'Expense', NULL, NULL, NULL, 1),
	(554, 0, 'تاج الدين احمد', 202, 'Supplier', NULL, NULL, NULL, 1),
	(555, 0, 'بليغ تاج الدين', 131, 'Customer', '780007276', 'صنعاء', NULL, 1),
	(556, 0, 'عميل نقدي', 131, 'Customer', NULL, NULL, NULL, 1),
	(558, 0, 'امير مهاب', 131, 'Customer', '777377303', 'صنعاء', NULL, 1),
	(559, 0, 'خليل الخولاني', 131, 'Customer', NULL, NULL, NULL, 1),
	(560, 0, 'محمد القطافي', 202, 'Supplier', NULL, NULL, NULL, 1),
	(561, 0, 'محمد القطافي', 131, 'Customer', NULL, NULL, NULL, 1),
	(562, 0, 'الصندوق الرئيسي', 111, 'Cashbox', NULL, NULL, NULL, 1),
	(563, 1, 'الصناديق والبنوك', 2, 'Cashbox', NULL, NULL, NULL, 1),
	(564, 0, 'balygh taj', 202, 'Supplier', NULL, NULL, NULL, 1),
	(566, 0, 'كمال قردوع', 131, 'Customer', '778939933', NULL, NULL, 1),
	(567, 0, 'يوسف تاج الدين', 131, 'Customer', '784447276', 'حجه', NULL, 1),
	(568, 0, 'بليغ', 131, 'Customer', '775588552', NULL, NULL, 1);

-- Dumping structure for table xau2.account_balances
CREATE TABLE IF NOT EXISTS `account_balances` (
  `AccountID` int NOT NULL,
  `CurrencyID` int NOT NULL,
  `CurrentBalance` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`AccountID`,`CurrencyID`),
  KEY `CurrencyID` (`CurrencyID`),
  CONSTRAINT `balances_fk_account` FOREIGN KEY (`AccountID`) REFERENCES `accounts` (`AccountID`) ON DELETE CASCADE,
  CONSTRAINT `balances_fk_currency` FOREIGN KEY (`CurrencyID`) REFERENCES `currencies` (`CurrencyID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau2.account_balances: ~5 rows (approximately)
INSERT INTO `account_balances` (`AccountID`, `CurrencyID`, `CurrentBalance`, `updated_at`) VALUES
	(121, 1, 6600000.0000, '2025-11-05 17:57:36'),
	(122, 1, 0.0000, '2025-10-27 23:14:15'),
	(554, 1, 0.0000, '2025-10-27 22:43:27'),
	(555, 1, 0.0000, '2025-10-27 23:14:15'),
	(562, 1, -6600000.0000, '2025-11-05 17:57:36');

-- Dumping structure for table xau2.audit_logs
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `action` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `model` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `meta` json DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=351 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau2.audit_logs: ~278 rows (approximately)
INSERT INTO `audit_logs` (`id`, `action`, `model`, `model_id`, `user_id`, `meta`, `created_at`) VALUES
	(15, 'created', 'transaction', 15, 1, '{"type": "Purchase", "amount": 1124442, "currency_id": "1"}', '2025-09-06 20:27:26'),
	(18, 'created', 'transaction', 18, 1, '{"type": "ScrapPurchase", "amount": 0, "currency_id": 1}', '2025-09-08 20:28:18'),
	(19, 'created', 'payment', 5, 1, '{"type": "journal", "amount": 50000, "currency_id": 1, "transaction_id": 18}', '2025-09-08 20:28:18'),
	(20, 'created', 'transaction', 18, 1, '"{\\"type\\":\\"ScrapPurchase\\",\\"amount\\":\\"1005000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-09-08 20:28:18'),
	(44, 'created', 'payment', 10, 1, '{"type": "receipt", "amount": 50000, "currency_id": 1, "transaction_id": null}', '2025-09-09 21:57:34'),
	(45, 'created', 'payment', 11, 1, '{"type": "receipt", "amount": 50000, "currency_id": 1, "transaction_id": null}', '2025-09-09 21:57:42'),
	(46, 'created', 'payment', 12, 1, '{"type": "receipt", "amount": 50000, "currency_id": 1, "transaction_id": null}', '2025-09-09 22:04:57'),
	(47, 'created', 'transaction', 38, 1, '{"type": "Purchase", "amount": 0, "currency_id": "1"}', '2025-09-10 18:10:22'),
	(48, 'created', 'transaction', 38, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"0.00\\",\\"currency_id\\":\\"1\\"}"', '2025-09-10 18:10:22'),
	(49, 'created', 'transaction', 39, 1, '{"type": "Purchase", "amount": 0, "currency_id": "1"}', '2025-09-10 18:35:56'),
	(50, 'created', 'transaction', 39, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"0.00\\",\\"currency_id\\":\\"1\\"}"', '2025-09-10 18:35:56'),
	(51, 'created', 'transaction', 40, 1, '{"type": "Purchase", "amount": 0, "currency_id": "1"}', '2025-09-10 18:56:30'),
	(52, 'created', 'transaction', 40, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"0.00\\",\\"currency_id\\":\\"1\\"}"', '2025-09-10 18:56:30'),
	(53, 'deleted', 'transaction', 40, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-09-10 19:34:03'),
	(54, 'deleted', 'transaction', 40, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"0.00\\",\\"transaction_number\\":\\"TRX-20250910-324115\\"}"', '2025-09-10 19:34:03'),
	(55, 'deleted', 'transaction', 39, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-09-10 19:34:11'),
	(56, 'deleted', 'transaction', 39, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"0.00\\",\\"transaction_number\\":\\"TRX-20250910-492920\\"}"', '2025-09-10 19:34:11'),
	(57, 'deleted', 'transaction', 38, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-09-10 19:34:21'),
	(58, 'deleted', 'transaction', 38, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"0.00\\",\\"transaction_number\\":\\"TRX-20250910-220554\\"}"', '2025-09-10 19:34:21'),
	(59, 'deleted', 'payment', 5, 1, '{"type": "journal", "amount": 50000, "currency_id": 1, "transaction_id": 18}', '2025-09-10 19:37:55'),
	(60, 'deleted', 'transaction', 18, 1, '{"type": "ScrapPurchase", "amount": 1005000, "currency_id": 1}', '2025-09-10 20:07:56'),
	(61, 'deleted', 'transaction', 18, 1, '"{\\"type\\":\\"ScrapPurchase\\",\\"amount\\":\\"1005000.00\\",\\"transaction_number\\":\\"TRX-20250908-028779\\"}"', '2025-09-10 20:07:56'),
	(62, 'created', 'transaction', 41, 1, '{"type": "Purchase", "amount": 0, "currency_id": "1"}', '2025-09-10 20:31:34'),
	(63, 'created', 'transaction', 41, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"0.00\\",\\"currency_id\\":\\"1\\"}"', '2025-09-10 20:31:34'),
	(64, 'created', 'transaction', 42, 1, '{"type": "Purchase", "amount": 0, "currency_id": "1"}', '2025-09-10 21:04:46'),
	(65, 'created', 'transaction', 42, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"0.00\\",\\"currency_id\\":\\"1\\"}"', '2025-09-10 21:04:46'),
	(66, 'created', 'transaction', 43, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-09-10 21:40:04'),
	(67, 'created', 'transaction', 43, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"100000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-09-10 21:40:04'),
	(68, 'deleted', 'transaction', 41, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-09-10 21:44:50'),
	(69, 'deleted', 'transaction', 41, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"0.00\\",\\"transaction_number\\":\\"TRX-20250910-614655\\"}"', '2025-09-10 21:44:50'),
	(70, 'deleted', 'transaction', 42, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-09-10 21:44:56'),
	(71, 'deleted', 'transaction', 42, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"0.00\\",\\"transaction_number\\":\\"TRX-20250911-942045\\"}"', '2025-09-10 21:44:56'),
	(72, 'created', 'transaction', 44, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-09-10 21:45:45'),
	(73, 'created', 'transaction', 44, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"100000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-09-10 21:45:45'),
	(74, 'created', 'transaction', 45, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-09-10 21:50:33'),
	(75, 'created', 'transaction', 45, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"100000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-09-10 21:50:33'),
	(76, 'created', 'transaction', 46, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-09-10 22:10:05'),
	(77, 'created', 'transaction', 46, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"10000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-09-10 22:10:05'),
	(78, 'deleted', 'transaction', 46, 1, '{"type": "Purchase", "amount": 10000, "currency_id": 1}', '2025-09-11 13:09:37'),
	(79, 'deleted', 'transaction', 46, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"10000.00\\",\\"transaction_number\\":\\"TRX-20250911-259622\\"}"', '2025-09-11 13:09:37'),
	(80, 'deleted', 'transaction', 45, 1, '{"type": "Purchase", "amount": 100000, "currency_id": 1}', '2025-09-11 13:09:41'),
	(81, 'deleted', 'transaction', 45, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"100000.00\\",\\"transaction_number\\":\\"TRX-20250911-830418\\"}"', '2025-09-11 13:09:41'),
	(82, 'deleted', 'transaction', 44, 1, '{"type": "Purchase", "amount": 100000, "currency_id": 1}', '2025-09-11 13:09:43'),
	(83, 'deleted', 'transaction', 44, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"100000.00\\",\\"transaction_number\\":\\"TRX-20250911-382057\\"}"', '2025-09-11 13:09:43'),
	(84, 'deleted', 'transaction', 43, 1, '{"type": "Purchase", "amount": 100000, "currency_id": 1}', '2025-09-11 13:09:46'),
	(85, 'deleted', 'transaction', 43, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"100000.00\\",\\"transaction_number\\":\\"TRX-20250911-252578\\"}"', '2025-09-11 13:09:46'),
	(86, 'created', 'transaction', 47, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-09-11 13:10:11'),
	(87, 'created', 'transaction', 47, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"250000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-09-11 13:10:11'),
	(88, 'created', 'transaction', 48, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-09-11 13:19:35'),
	(89, 'created', 'transaction', 48, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"250000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-09-11 13:19:35'),
	(90, 'created', 'transaction', 49, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-09-11 13:28:29'),
	(91, 'created', 'transaction', 49, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"400000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-09-11 13:28:29'),
	(92, 'created', 'transaction', 50, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-09-11 13:32:12'),
	(93, 'created', 'transaction', 50, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"4950000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-09-11 13:32:12'),
	(94, 'deleted', 'transaction', 50, 1, '{"type": "Purchase", "amount": 4950000, "currency_id": 1}', '2025-09-11 13:32:29'),
	(95, 'deleted', 'transaction', 50, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"4950000.00\\",\\"transaction_number\\":\\"TRX-20250911-792544\\"}"', '2025-09-11 13:32:29'),
	(96, 'deleted', 'transaction', 49, 1, '{"type": "Purchase", "amount": 400000, "currency_id": 1}', '2025-09-11 13:32:32'),
	(97, 'deleted', 'transaction', 49, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"400000.00\\",\\"transaction_number\\":\\"TRX-20250911-404970\\"}"', '2025-09-11 13:32:32'),
	(98, 'deleted', 'transaction', 48, 1, '{"type": "Purchase", "amount": 250000, "currency_id": 1}', '2025-09-11 13:32:35'),
	(99, 'deleted', 'transaction', 48, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"250000.00\\",\\"transaction_number\\":\\"TRX-20250911-264099\\"}"', '2025-09-11 13:32:35'),
	(100, 'deleted', 'transaction', 47, 1, '{"type": "Purchase", "amount": 250000, "currency_id": 1}', '2025-09-11 13:32:37'),
	(101, 'deleted', 'transaction', 47, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"250000.00\\",\\"transaction_number\\":\\"TRX-20250911-784254\\"}"', '2025-09-11 13:32:37'),
	(102, 'created', 'transaction', 51, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-09-11 16:04:06'),
	(103, 'created', 'transaction', 51, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"300000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-09-11 16:04:06'),
	(104, 'deleted', 'payment', 12, 1, '{"type": "receipt", "amount": 50000, "currency_id": 1, "transaction_id": null}', '2025-09-11 16:10:40'),
	(105, 'created', 'payment', 13, 1, '{"type": "receipt", "amount": 50000, "currency_id": 1, "transaction_id": null}', '2025-09-11 16:31:12'),
	(106, 'created', 'payment', 14, 1, '{"type": "receipt", "amount": 50000, "currency_id": 1, "transaction_id": null}', '2025-09-11 16:31:18'),
	(107, 'deleted', 'payment', 14, 1, '{"type": "receipt", "amount": 50000, "currency_id": 1, "transaction_id": null}', '2025-09-11 19:40:21'),
	(108, 'deleted', 'payment', 13, 1, '{"type": "receipt", "amount": 50000, "currency_id": 1, "transaction_id": null}', '2025-09-11 19:40:23'),
	(109, 'deleted', 'payment', 11, 1, '{"type": "receipt", "amount": 50000, "currency_id": 1, "transaction_id": null}', '2025-09-11 19:40:25'),
	(110, 'deleted', 'payment', 10, 1, '{"type": "receipt", "amount": 50000, "currency_id": 1, "transaction_id": null}', '2025-09-11 19:40:28'),
	(111, 'created', 'transaction', 52, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-09-11 22:38:52'),
	(112, 'created', 'transaction', 52, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"550000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-09-11 22:38:52'),
	(113, 'created', 'transaction', 53, 1, '{"type": "Sale", "amount": 508000, "currency_id": 1}', '2025-09-11 23:25:28'),
	(114, 'created', 'transaction', 58, 1, '{"type": "Sale", "amount": 505000, "currency_id": 1}', '2025-09-12 00:00:57'),
	(115, 'deleted', 'transaction', 52, 1, '{"type": "Purchase", "amount": 550000, "currency_id": 1}', '2025-09-12 01:49:00'),
	(116, 'deleted', 'transaction', 52, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"550000.00\\",\\"transaction_number\\":\\"TRX-20250912-333968\\"}"', '2025-09-12 01:49:00'),
	(117, 'created', 'transaction', 59, 1, '{"type": "Sale", "amount": 0, "currency_id": 1}', '2025-09-12 16:13:33'),
	(118, 'created', 'transaction', 60, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-09-12 16:15:53'),
	(119, 'created', 'transaction', 60, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"1200000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-09-12 16:15:53'),
	(120, 'created', 'transaction', 61, 1, '{"type": "Sale", "amount": 1200000, "currency_id": 1}', '2025-09-12 16:17:35'),
	(121, 'deleted', 'transaction', 59, 1, '{"type": "Sale", "amount": 0, "currency_id": 1}', '2025-09-12 16:19:17'),
	(122, 'deleted', 'sale_transaction', 59, 1, '"{\\"transaction_number\\":\\"SALE-2025-7572\\",\\"total_amount\\":\\"0.00\\",\\"deleted_at\\":\\"2025-09-12T19:19:17.046212Z\\"}"', '2025-09-12 16:19:17'),
	(123, 'deleted', 'transaction', 61, 1, '{"type": "Sale", "amount": 1200000, "currency_id": 1}', '2025-09-12 16:24:37'),
	(124, 'deleted', 'sale_transaction', 61, 1, '"{\\"transaction_number\\":\\"SALE-2025-7312\\",\\"total_amount\\":\\"1200000.00\\",\\"deleted_at\\":\\"2025-09-12T19:24:37.427462Z\\"}"', '2025-09-12 16:24:37'),
	(125, 'created', 'transaction', 62, 1, '{"type": "Sale", "amount": 1920000, "currency_id": 1}', '2025-09-12 16:25:04'),
	(126, 'created', 'transaction', 63, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-09-12 17:14:50'),
	(127, 'created', 'transaction', 63, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"2750000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-09-12 17:14:51'),
	(128, 'deleted', 'transaction', 62, 1, '{"type": "Sale", "amount": 1920000, "currency_id": 1}', '2025-09-12 17:34:19'),
	(129, 'deleted', 'sale_transaction', 62, 1, '"{\\"transaction_number\\":\\"SALE-2025-4734\\",\\"total_amount\\":\\"1920000.00\\",\\"deleted_at\\":\\"2025-09-12T20:34:19.132018Z\\"}"', '2025-09-12 17:34:19'),
	(130, 'deleted', 'transaction', 60, 1, '{"type": "Purchase", "amount": 1200000, "currency_id": 1}', '2025-09-12 17:34:36'),
	(131, 'deleted', 'transaction', 60, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"1200000.00\\",\\"transaction_number\\":\\"TRX-20250912-883696\\"}"', '2025-09-12 17:34:36'),
	(132, 'created', 'transaction', 64, 1, '{"type": "Sale", "amount": 3300000, "currency_id": 1}', '2025-09-12 17:36:59'),
	(133, 'created', 'transaction', 65, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-09-12 20:18:01'),
	(134, 'created', 'payment', 15, 1, '{"type": "disbursement", "amount": 1500000, "currency_id": 1, "transaction_id": 65}', '2025-09-12 20:18:01'),
	(135, 'created', 'transaction', 65, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"2000000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-09-12 20:18:02'),
	(136, 'created', 'transaction', 71, 1, '{"type": "Sale", "amount": 100, "currency_id": 1}', '2025-09-12 20:38:08'),
	(137, 'created', 'transaction', 72, 1, '{"type": "Sale", "amount": 2500000, "currency_id": 1}', '2025-09-12 20:40:09'),
	(138, 'created', 'transaction', 73, 1, '{"type": "Sale", "amount": 200000, "currency_id": 1}', '2025-09-12 21:49:53'),
	(139, 'created', 'transaction', 74, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-09-14 19:07:29'),
	(140, 'created', 'payment', 20, 1, '{"type": "disbursement", "amount": 500000, "currency_id": 1, "transaction_id": 74}', '2025-09-14 19:07:29'),
	(141, 'created', 'transaction', 74, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"1100000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-09-14 19:07:29'),
	(142, 'created', 'transaction', 75, 1, '{"type": "Sale", "amount": 5500000, "currency_id": 1}', '2025-09-18 20:40:53'),
	(143, 'created', 'transaction', 76, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-09-19 09:19:12'),
	(144, 'created', 'payment', 21, 1, '{"type": "disbursement", "amount": 600000, "currency_id": 1, "transaction_id": 76}', '2025-09-19 09:19:12'),
	(145, 'created', 'transaction', 76, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"25000000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-09-19 09:19:12'),
	(146, 'created', 'transaction', 77, 1, '{"type": "Sale", "amount": 0, "currency_id": 1}', '2025-09-19 09:56:39'),
	(147, 'created', 'sale_transaction', 77, 1, '"{\\"transaction_number\\":\\"SALE-20250919-0001\\",\\"customer_id\\":556,\\"total_amount\\":125000,\\"paid_amount\\":0,\\"items_count\\":1}"', '2025-09-19 09:56:40'),
	(148, 'deleted', 'transaction', 77, 1, '{"type": "Sale", "amount": 125000, "currency_id": 1}', '2025-09-19 09:58:17'),
	(149, 'deleted', 'sale_transaction', 77, 1, '"{\\"transaction_number\\":\\"SALE-20250919-0001\\",\\"total_amount\\":\\"125000.00\\",\\"deleted_at\\":\\"2025-09-19T12:58:17.581681Z\\"}"', '2025-09-19 09:58:17'),
	(150, 'created', 'transaction', 78, 1, '{"type": "Sale", "amount": 0, "currency_id": 1}', '2025-09-19 09:59:22'),
	(151, 'created', 'sale_transaction', 78, 1, '"{\\"transaction_number\\":\\"SALE-20250919-0001\\",\\"customer_id\\":555,\\"total_amount\\":27500000,\\"paid_amount\\":0,\\"items_count\\":1}"', '2025-09-19 09:59:22'),
	(152, 'created', 'transaction', 79, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-09-19 15:26:32'),
	(153, 'created', 'payment', 22, 1, '{"type": "disbursement", "amount": 5000, "currency_id": 1, "transaction_id": 79}', '2025-09-19 15:26:32'),
	(154, 'created', 'transaction', 79, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"2500000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-09-19 15:26:32'),
	(155, 'deleted', 'payment', 22, 1, '{"type": "disbursement", "amount": 5000, "currency_id": 1, "transaction_id": 79}', '2025-09-19 15:39:16'),
	(156, 'deleted', 'payment', 21, 1, '{"type": "disbursement", "amount": 600000, "currency_id": 1, "transaction_id": 76}', '2025-09-19 15:39:20'),
	(157, 'deleted', 'payment', 20, 1, '{"type": "disbursement", "amount": 500000, "currency_id": 1, "transaction_id": 74}', '2025-09-19 15:39:25'),
	(158, 'deleted', 'payment', 19, 1, '{"type": "transfer", "amount": 100, "currency_id": 1, "transaction_id": 65}', '2025-09-19 15:39:34'),
	(159, 'deleted', 'payment', 18, 1, '{"type": "transfer", "amount": 100, "currency_id": 1, "transaction_id": 65}', '2025-09-19 15:39:36'),
	(160, 'deleted', 'payment', 17, 1, '{"type": "receipt", "amount": 2000000, "currency_id": 1, "transaction_id": 72}', '2025-09-19 15:39:39'),
	(161, 'deleted', 'payment', 16, 1, '{"type": "receipt", "amount": 100, "currency_id": 1, "transaction_id": 71}', '2025-09-19 15:39:41'),
	(162, 'deleted', 'payment', 15, 1, '{"type": "disbursement", "amount": 1500000, "currency_id": 1, "transaction_id": 65}', '2025-09-19 15:39:45'),
	(163, 'created', 'transaction', 80, 1, '{"type": "Sale", "amount": 0, "currency_id": 1}', '2025-09-19 16:21:02'),
	(164, 'created', 'sale_transaction', 80, 1, '"{\\"transaction_number\\":\\"SALE-20250919-0002\\",\\"customer_id\\":556,\\"total_amount\\":2750000,\\"paid_amount\\":0,\\"items_count\\":1}"', '2025-09-19 16:21:02'),
	(165, 'created', 'transaction', 81, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-09-19 17:28:17'),
	(166, 'created', 'payment', 23, 1, '{"type": "disbursement", "amount": 50000, "currency_id": 1, "transaction_id": 81}', '2025-09-19 17:28:17'),
	(167, 'created', 'transaction', 81, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"20000000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-09-19 17:28:17'),
	(168, 'created', 'transaction', 82, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-09-19 18:05:57'),
	(169, 'created', 'transaction', 82, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"2500000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-09-19 18:05:57'),
	(170, 'created', 'transaction', 83, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-09-19 20:22:38'),
	(171, 'created', 'transaction', 83, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"2500000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-09-19 20:22:38'),
	(172, 'created', 'transaction', 84, 1, '{"type": "Sale", "amount": 0, "currency_id": 1}', '2025-09-19 20:23:45'),
	(173, 'created', 'sale_transaction', 84, 1, '"{\\"transaction_number\\":\\"SALE-20250919-0003\\",\\"customer_id\\":556,\\"total_amount\\":27500000,\\"paid_amount\\":0,\\"items_count\\":1}"', '2025-09-19 20:23:45'),
	(174, 'deleted', 'transaction', 84, 1, '{"type": "Sale", "amount": 27500000, "currency_id": 1}', '2025-09-19 20:24:43'),
	(175, 'deleted', 'sale_transaction', 84, 1, '"{\\"transaction_number\\":\\"SALE-20250919-0003\\",\\"total_amount\\":\\"27500000.00\\",\\"deleted_at\\":\\"2025-09-19T23:24:43.096534Z\\"}"', '2025-09-19 20:24:43'),
	(176, 'deleted', 'transaction', 78, 1, '{"type": "Sale", "amount": 27500000, "currency_id": 1}', '2025-09-19 20:25:10'),
	(177, 'deleted', 'sale_transaction', 78, 1, '"{\\"transaction_number\\":\\"SALE-20250919-0001\\",\\"total_amount\\":\\"27500000.00\\",\\"deleted_at\\":\\"2025-09-19T23:25:10.763239Z\\"}"', '2025-09-19 20:25:10'),
	(178, 'created', 'transaction', 85, 1, '{"type": "Sale", "amount": 0, "currency_id": 1}', '2025-09-19 20:39:25'),
	(179, 'created', 'sale_transaction', 85, 1, '"{\\"transaction_number\\":\\"SALE-20250919-0003\\",\\"customer_id\\":555,\\"total_amount\\":3000000,\\"paid_amount\\":0,\\"items_count\\":1}"', '2025-09-19 20:39:25'),
	(180, 'deleted', 'transaction', 85, 1, '{"type": "Sale", "amount": 3000000, "currency_id": 1}', '2025-09-19 20:40:52'),
	(181, 'deleted', 'sale_transaction', 85, 1, '"{\\"transaction_number\\":\\"SALE-20250919-0003\\",\\"total_amount\\":\\"3000000.00\\",\\"deleted_at\\":\\"2025-09-19T23:40:52.575715Z\\"}"', '2025-09-19 20:40:52'),
	(182, 'created', 'transaction', 86, 1, '{"type": "Sale", "amount": 0, "currency_id": 1}', '2025-09-19 20:41:12'),
	(183, 'created', 'sale_transaction', 86, 1, '"{\\"transaction_number\\":\\"SALE-20250919-0003\\",\\"customer_id\\":556,\\"total_amount\\":30000000,\\"paid_amount\\":0,\\"items_count\\":1}"', '2025-09-19 20:41:12'),
	(184, 'deleted', 'transaction', 83, 1, '{"type": "Purchase", "amount": 2500000, "currency_id": 1}', '2025-10-23 09:51:05'),
	(185, 'deleted', 'transaction', 83, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"2500000.00\\",\\"transaction_number\\":\\"TRX-20250919-375269\\"}"', '2025-10-23 09:51:05'),
	(186, 'deleted', 'transaction', 82, 1, '{"type": "Purchase", "amount": 2500000, "currency_id": 1}', '2025-10-23 09:51:09'),
	(187, 'deleted', 'transaction', 82, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"2500000.00\\",\\"transaction_number\\":\\"TRX-20250919-175817\\"}"', '2025-10-23 09:51:09'),
	(188, 'deleted', 'transaction', 79, 1, '{"type": "Purchase", "amount": 2500000, "currency_id": 1}', '2025-10-23 09:51:24'),
	(189, 'deleted', 'transaction', 79, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"2500000.00\\",\\"transaction_number\\":\\"TRX-20250919-017356\\"}"', '2025-10-23 09:51:24'),
	(190, 'deleted', 'transaction', 76, 1, '{"type": "Purchase", "amount": 25000000, "currency_id": 1}', '2025-10-23 09:51:29'),
	(191, 'deleted', 'transaction', 76, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"25000000.00\\",\\"transaction_number\\":\\"TRX-20250919-812696\\"}"', '2025-10-23 09:51:29'),
	(192, 'deleted', 'transaction', 74, 1, '{"type": "Purchase", "amount": 1100000, "currency_id": 1}', '2025-10-23 09:51:34'),
	(193, 'deleted', 'transaction', 74, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"1100000.00\\",\\"transaction_number\\":\\"TRX-20250914-128840\\"}"', '2025-10-23 09:51:34'),
	(194, 'deleted', 'transaction', 65, 1, '{"type": "Purchase", "amount": 2000000, "currency_id": 1}', '2025-10-23 09:51:37'),
	(195, 'deleted', 'transaction', 65, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"2000000.00\\",\\"transaction_number\\":\\"TRX-20250912-445982\\"}"', '2025-10-23 09:51:37'),
	(196, 'deleted', 'transaction', 63, 1, '{"type": "Purchase", "amount": 2750000, "currency_id": 1}', '2025-10-23 09:53:11'),
	(197, 'deleted', 'transaction', 63, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"2750000.00\\",\\"transaction_number\\":\\"TRX-20250912-453170\\"}"', '2025-10-23 09:53:11'),
	(199, 'created', 'transaction', 88, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-10-23 10:00:15'),
	(200, 'created', 'transaction', 88, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"87840.00\\",\\"currency_id\\":\\"1\\"}"', '2025-10-23 10:00:16'),
	(201, 'created', 'transaction', 89, 1, '{"type": "Sale", "amount": 0, "currency_id": 1}', '2025-10-23 10:02:02'),
	(202, 'created', 'sale_transaction', 89, 1, '"{\\"transaction_number\\":\\"SALE-20251023-0001\\",\\"customer_id\\":556,\\"total_amount\\":93600,\\"paid_amount\\":0,\\"items_count\\":1}"', '2025-10-23 10:02:02'),
	(203, 'deleted', 'transaction', 89, 1, '{"type": "Sale", "amount": 93600, "currency_id": 1}', '2025-10-23 10:11:34'),
	(204, 'deleted', 'sale_transaction', 89, 1, '"{\\"transaction_number\\":\\"SALE-20251023-0001\\",\\"total_amount\\":\\"93600.00\\",\\"deleted_at\\":\\"2025-10-23T13:11:34.401280Z\\"}"', '2025-10-23 10:11:34'),
	(205, 'created', 'transaction', 90, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-10-23 11:41:53'),
	(206, 'created', 'transaction', 90, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"33600.00\\",\\"currency_id\\":\\"1\\"}"', '2025-10-23 11:41:53'),
	(207, 'created', 'transaction', 91, 1, '{"type": "Sale", "amount": 0, "currency_id": 1}', '2025-10-23 11:46:37'),
	(208, 'created', 'sale_transaction', 91, 1, '"{\\"transaction_number\\":\\"SALE-20251023-0001\\",\\"customer_id\\":556,\\"total_amount\\":36400,\\"paid_amount\\":0,\\"items_count\\":1}"', '2025-10-23 11:46:37'),
	(209, 'created', 'transaction', 92, 1, '{"type": "Sale", "amount": 0, "currency_id": 1}', '2025-10-23 11:49:47'),
	(210, 'created', 'sale_transaction', 92, 1, '"{\\"transaction_number\\":\\"SALE-20251023-0002\\",\\"customer_id\\":556,\\"total_amount\\":93600,\\"paid_amount\\":0,\\"items_count\\":1}"', '2025-10-23 11:49:47'),
	(211, 'created', 'transaction', 94, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-10-23 20:31:17'),
	(212, 'created', 'transaction', 94, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"3250000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-10-23 20:31:17'),
	(214, 'created', 'transaction', 96, 1, '{"type": "ScrapPurchase", "amount": 0, "currency_id": 1}', '2025-10-24 14:53:52'),
	(215, 'created', 'payment', 1, 1, '{"type": "journal", "amount": 2700000, "currency_id": 1, "transaction_id": 96}', '2025-10-24 14:53:53'),
	(216, 'created', 'transaction', 96, 1, '"{\\"type\\":\\"ScrapPurchase\\",\\"amount\\":\\"2700000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-10-24 14:53:53'),
	(217, 'created', 'transaction', 97, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-10-24 15:03:03'),
	(218, 'created', 'payment', 2, 1, '{"type": "disbursement", "amount": 2900000, "currency_id": 1, "transaction_id": 97}', '2025-10-24 15:03:03'),
	(219, 'created', 'transaction', 97, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"2900000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-10-24 15:03:03'),
	(220, 'deleted', 'transaction', 97, 1, '{"type": "Purchase", "amount": 2900000, "currency_id": 1}', '2025-10-24 15:09:20'),
	(221, 'deleted', 'transaction', 97, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"2900000.00\\",\\"transaction_number\\":\\"TRX-20251024-962973\\"}"', '2025-10-24 15:09:20'),
	(222, 'created', 'transaction', 98, 1, '{"type": "ScrapPurchase", "amount": 0, "currency_id": 1}', '2025-10-24 15:12:28'),
	(223, 'created', 'payment', 3, 1, '{"type": "journal", "amount": 3000000, "currency_id": 1, "transaction_id": 98}', '2025-10-24 15:12:28'),
	(224, 'created', 'transaction', 98, 1, '"{\\"type\\":\\"ScrapPurchase\\",\\"amount\\":\\"3000000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-10-24 15:12:28'),
	(225, 'created', 'transaction', 99, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-10-24 15:40:14'),
	(226, 'created', 'payment', 4, 1, '{"type": "disbursement", "amount": 2900000, "currency_id": 1, "transaction_id": 99}', '2025-10-24 15:40:14'),
	(227, 'created', 'transaction', 99, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"2900000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-10-24 15:40:14'),
	(228, 'deleted', 'transaction', 99, 1, '{"type": "Purchase", "amount": 2900000, "currency_id": 1}', '2025-10-24 15:40:43'),
	(229, 'deleted', 'transaction', 99, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"2900000.00\\",\\"transaction_number\\":\\"TRX-20251024-853968\\"}"', '2025-10-24 15:40:43'),
	(230, 'created', 'transaction', 100, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-10-24 15:47:04'),
	(231, 'created', 'payment', 5, 1, '{"type": "disbursement", "amount": 5800000, "currency_id": 1, "transaction_id": 100}', '2025-10-24 15:47:04'),
	(232, 'created', 'transaction', 100, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"5800000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-10-24 15:47:04'),
	(233, 'deleted', 'transaction', 100, 1, '{"type": "Purchase", "amount": 5800000, "currency_id": 1}', '2025-10-24 15:47:16'),
	(234, 'deleted', 'transaction', 100, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"5800000.00\\",\\"transaction_number\\":\\"TRX-20251024-889181\\"}"', '2025-10-24 15:47:16'),
	(235, 'created', 'transaction', 101, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-10-24 15:50:05'),
	(236, 'created', 'payment', 6, 1, '{"type": "disbursement", "amount": 7500000, "currency_id": 1, "transaction_id": 101}', '2025-10-24 15:50:05'),
	(237, 'created', 'transaction', 101, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"7500000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-10-24 15:50:05'),
	(238, 'deleted', 'transaction', 101, 1, '{"type": "Purchase", "amount": 7500000, "currency_id": 1}', '2025-10-24 15:50:10'),
	(239, 'deleted', 'transaction', 101, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"7500000.00\\",\\"transaction_number\\":\\"TRX-20251024-109813\\"}"', '2025-10-24 15:50:10'),
	(240, 'created', 'transaction', 102, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-10-24 15:53:30'),
	(241, 'created', 'payment', 7, 1, '{"type": "disbursement", "amount": 70000000, "currency_id": 1, "transaction_id": 102}', '2025-10-24 15:53:30'),
	(242, 'created', 'transaction', 102, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"70000000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-10-24 15:53:30'),
	(243, 'deleted', 'transaction', 102, 1, '{"type": "Purchase", "amount": 70000000, "currency_id": 1}', '2025-10-24 15:53:38'),
	(244, 'deleted', 'transaction', 102, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"70000000.00\\",\\"transaction_number\\":\\"TRX-20251024-018511\\"}"', '2025-10-24 15:53:38'),
	(245, 'created', 'transaction', 103, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-10-24 15:58:37'),
	(246, 'created', 'payment', 8, 1, '{"type": "disbursement", "amount": 65000000, "currency_id": 1, "transaction_id": 103}', '2025-10-24 15:58:37'),
	(247, 'created', 'transaction', 103, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"65000000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-10-24 15:58:37'),
	(248, 'deleted', 'transaction', 103, 1, '{"type": "Purchase", "amount": 65000000, "currency_id": 1}', '2025-10-24 15:58:44'),
	(249, 'deleted', 'transaction', 103, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"65000000.00\\",\\"transaction_number\\":\\"TRX-20251024-014362\\"}"', '2025-10-24 15:58:44'),
	(250, 'created', 'transaction', 104, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-10-24 16:03:06'),
	(251, 'created', 'payment', 9, 1, '{"type": "disbursement", "amount": 6000000, "currency_id": 1, "transaction_id": 104}', '2025-10-24 16:03:06'),
	(252, 'created', 'transaction', 104, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"6000000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-10-24 16:03:06'),
	(253, 'deleted', 'transaction', 104, 1, '{"type": "Purchase", "amount": 6000000, "currency_id": 1}', '2025-10-24 16:43:16'),
	(254, 'deleted', 'transaction', 104, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"6000000.00\\",\\"transaction_number\\":\\"TRX-20251024-387631\\"}"', '2025-10-24 16:43:16'),
	(255, 'created', 'transaction', 105, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-10-24 16:44:45'),
	(256, 'created', 'payment', 10, 1, '{"type": "disbursement", "amount": 3050000, "currency_id": 1, "transaction_id": 105}', '2025-10-24 16:44:45'),
	(257, 'created', 'transaction', 105, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"3050000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-10-24 16:44:45'),
	(258, 'created', 'transaction', 106, 1, '{"type": "Sale", "amount": 0, "currency_id": 1}', '2025-10-24 18:05:23'),
	(259, 'created', 'sale_transaction', 106, 1, '"{\\"transaction_number\\":\\"SALE-20251024-0001\\",\\"customer_id\\":556,\\"total_amount\\":3500000,\\"paid_amount\\":0,\\"items_count\\":1}"', '2025-10-24 18:05:23'),
	(260, 'deleted', 'transaction', 106, 1, '{"type": "Sale", "amount": 3500000, "currency_id": 1}', '2025-10-24 18:06:59'),
	(261, 'deleted', 'sale_transaction', 106, 1, '"{\\"transaction_number\\":\\"SALE-20251024-0001\\",\\"total_amount\\":\\"3500000.00\\",\\"deleted_at\\":\\"2025-10-24T21:06:59.896545Z\\"}"', '2025-10-24 18:06:59'),
	(262, 'created', 'transaction', 107, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-10-24 18:41:14'),
	(263, 'created', 'payment', 1, 1, '{"type": "disbursement", "amount": 2950000, "currency_id": 1, "transaction_id": 107}', '2025-10-24 18:41:14'),
	(264, 'created', 'transaction', 107, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"2950000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-10-24 18:41:15'),
	(265, 'created', 'transaction', 108, 1, '{"type": "Sale", "amount": 0, "currency_id": 1}', '2025-10-24 18:42:56'),
	(266, 'created', 'sale_transaction', 108, 1, '"{\\"transaction_number\\":\\"SALE-20251024-0001\\",\\"customer_id\\":556,\\"total_amount\\":3500000,\\"paid_amount\\":0,\\"items_count\\":1}"', '2025-10-24 18:42:56'),
	(267, 'created', 'transaction', 109, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-10-24 18:46:55'),
	(268, 'created', 'payment', 1, 1, '{"type": "disbursement", "amount": 3540000, "currency_id": 1, "transaction_id": 109}', '2025-10-24 18:46:55'),
	(269, 'created', 'transaction', 109, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"3540000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-10-24 18:46:55'),
	(270, 'created', 'transaction', 110, 1, '{"type": "Sale", "amount": 0, "currency_id": 1}', '2025-10-24 18:48:50'),
	(271, 'created', 'sale_transaction', 110, 1, '"{\\"transaction_number\\":\\"SALE-20251024-0001\\",\\"customer_id\\":556,\\"total_amount\\":4500000,\\"paid_amount\\":0,\\"items_count\\":1}"', '2025-10-24 18:48:50'),
	(272, 'created', 'transaction', 111, 1, '{"type": "Purchase", "amount": 0, "currency_id": 1}', '2025-10-24 18:59:38'),
	(273, 'created', 'payment', 2, 1, '{"type": "disbursement", "amount": 4575000, "currency_id": 1, "transaction_id": 111}', '2025-10-24 18:59:38'),
	(274, 'created', 'transaction', 111, 1, '"{\\"type\\":\\"Purchase\\",\\"amount\\":\\"4575000.00\\",\\"currency_id\\":\\"1\\"}"', '2025-10-24 18:59:38'),
	(276, 'created', 'transaction', 113, 1, '{"type": "Sale", "amount": 0, "currency_id": 1}', '2025-10-24 19:04:10'),
	(277, 'created', 'payment', 3, 1, '{"type": "receipt", "amount": 5625000, "currency_id": 1, "transaction_id": 113}', '2025-10-24 19:04:10'),
	(278, 'created', 'sale_transaction', 113, 1, '"{\\"transaction_number\\":\\"SALE-20251024-0001\\",\\"customer_id\\":556,\\"total_amount\\":5625000,\\"paid_amount\\":5625000,\\"items_count\\":1}"', '2025-10-24 19:04:10'),
	(279, 'created', 'transaction', 114, 1, '{"type": "Sale", "amount": 0, "currency_id": 1}', '2025-10-26 15:13:55'),
	(280, 'created', 'payment', 1, 1, '{"type": "receipt", "amount": 1400000, "currency_id": 1, "transaction_id": 114}', '2025-10-26 15:13:56'),
	(281, 'created', 'sale_transaction', 114, 1, '"{\\"transaction_number\\":\\"SALE-20251026-0001\\",\\"customer_id\\":556,\\"total_amount\\":1400000,\\"paid_amount\\":1400000,\\"items_count\\":1}"', '2025-10-26 15:13:56'),
	(282, 'created', 'transaction', 115, 1, '{"type": "Sale", "amount": 0, "currency_id": 1}', '2025-10-27 10:42:43'),
	(283, 'created', 'payment', 2, 1, '{"type": "receipt", "amount": 3250000, "currency_id": 1, "transaction_id": 115}', '2025-10-27 10:42:44'),
	(284, 'created', 'sale_transaction', 115, 1, '"{\\"transaction_number\\":\\"SALE-20251027-0001\\",\\"customer_id\\":556,\\"total_amount\\":3250000,\\"paid_amount\\":3250000,\\"items_count\\":1}"', '2025-10-27 10:42:44'),
	(285, 'deleted', 'transaction', 114, 1, '{"type": "Sale", "amount": 1400000, "currency_id": 1}', '2025-10-27 10:50:28'),
	(286, 'deleted', 'sale_transaction', 114, 1, '"{\\"transaction_number\\":\\"SALE-20251026-0001\\",\\"total_amount\\":\\"1400000.00\\",\\"deleted_at\\":\\"2025-10-27T13:50:28.961010Z\\"}"', '2025-10-27 10:50:28'),
	(287, 'deleted', 'transaction', 115, 1, '{"type": "Sale", "amount": 3250000, "currency_id": 1}', '2025-10-27 10:50:31'),
	(288, 'deleted', 'sale_transaction', 115, 1, '"{\\"transaction_number\\":\\"SALE-20251027-0001\\",\\"total_amount\\":\\"3250000.00\\",\\"deleted_at\\":\\"2025-10-27T13:50:31.473558Z\\"}"', '2025-10-27 10:50:31'),
	(289, 'created', 'transaction', 116, 1, '{"type": "Sale", "amount": 0, "currency_id": 1}', '2025-10-27 10:57:59'),
	(290, 'created', 'payment', 3, 1, '{"type": "receipt", "amount": 7000000, "currency_id": 1, "transaction_id": 116}', '2025-10-27 10:57:59'),
	(291, 'created', 'sale_transaction', 116, 1, '"{\\"transaction_number\\":\\"SALE-20251027-0001\\",\\"customer_id\\":556,\\"total_amount\\":7000000,\\"paid_amount\\":7000000,\\"items_count\\":1}"', '2025-10-27 10:57:59'),
	(292, 'deleted', 'transaction', 116, 1, '{"type": "Sale", "amount": 7000000, "currency_id": 1}', '2025-10-27 12:10:09'),
	(293, 'deleted', 'sale_transaction', 116, 1, '"{\\"transaction_number\\":\\"SALE-20251027-0001\\",\\"total_amount\\":\\"7000000.00\\",\\"deleted_at\\":\\"2025-10-27T15:10:09.668717Z\\"}"', '2025-10-27 12:10:09'),
	(294, 'created', 'transaction', 117, 1, '{"type": "Sale", "amount": 0, "currency_id": 1}', '2025-10-27 12:55:52'),
	(295, 'created', 'payment', 4, 1, '{"type": "receipt", "amount": 3500000, "currency_id": 1, "transaction_id": 117}', '2025-10-27 12:55:52'),
	(296, 'created', 'sale_transaction', 117, 1, '"{\\"transaction_number\\":\\"SALE-20251027-0001\\",\\"customer_id\\":556,\\"total_amount\\":3500000,\\"paid_amount\\":3500000,\\"items_count\\":1}"', '2025-10-27 12:55:52'),
	(297, 'deleted', 'transaction', 117, 1, '{"type": "Sale", "amount": 3500000, "currency_id": 1}', '2025-10-27 12:57:53'),
	(298, 'deleted', 'sale_transaction', 117, 1, '"{\\"transaction_number\\":\\"SALE-20251027-0001\\",\\"total_amount\\":\\"3500000.00\\",\\"deleted_at\\":\\"2025-10-27T15:57:53.738168Z\\"}"', '2025-10-27 12:57:53'),
	(299, 'created', 'transaction', 118, 1, '{"type": "Sale", "amount": 0, "currency_id": 1}', '2025-10-27 14:27:24'),
	(300, 'created', 'payment', 5, 1, '{"type": "receipt", "amount": 3250000, "currency_id": 1, "transaction_id": 118}', '2025-10-27 14:27:24'),
	(301, 'created', 'sale_transaction', 118, 1, '"{\\"transaction_number\\":\\"SALE-20251027-0001\\",\\"customer_id\\":556,\\"total_amount\\":3250000,\\"paid_amount\\":3250000,\\"items_count\\":1}"', '2025-10-27 14:27:24'),
	(302, 'deleted', 'transaction', 118, 1, '{"type": "Sale", "amount": 3250000, "currency_id": 1}', '2025-10-27 15:55:45'),
	(303, 'deleted', 'sale_transaction', 118, 1, '"{\\"transaction_number\\":\\"SALE-20251027-0001\\",\\"total_amount\\":\\"3250000.00\\",\\"deleted_at\\":\\"2025-10-27T18:55:45.609610Z\\"}"', '2025-10-27 15:55:45'),
	(316, 'created', 'transaction', 131, 1, '{"type": "Purchase", "amount": 2500000, "currency_id": 1}', '2025-10-27 21:44:21'),
	(317, 'deleted', 'transaction', 131, 1, '{"type": "Purchase", "amount": 2500000, "currency_id": 1}', '2025-10-27 21:51:28'),
	(318, 'created', 'transaction', 132, 1, '{"type": "Purchase", "amount": 3400000, "currency_id": 1}', '2025-10-27 21:58:00'),
	(319, 'created', 'transaction', 133, 1, '{"type": "Purchase", "amount": 3400000, "currency_id": 1}', '2025-10-27 21:58:08'),
	(320, 'created', 'transaction', 134, 1, '{"type": "Purchase", "amount": 3400000, "currency_id": 1}', '2025-10-27 21:58:42'),
	(321, 'created', 'transaction', 135, 1, '{"type": "Purchase", "amount": 3400000, "currency_id": 1}', '2025-10-27 21:59:04'),
	(322, 'created', 'transaction', 136, 1, '{"type": "Purchase", "amount": 3400000, "currency_id": 1}', '2025-10-27 22:00:36'),
	(323, 'deleted', 'transaction', 132, 1, '{"type": "Purchase", "amount": 3400000, "currency_id": 1}', '2025-10-27 22:01:45'),
	(324, 'deleted', 'transaction', 134, 1, '{"type": "Purchase", "amount": 3400000, "currency_id": 1}', '2025-10-27 22:01:49'),
	(325, 'deleted', 'transaction', 135, 1, '{"type": "Purchase", "amount": 3400000, "currency_id": 1}', '2025-10-27 22:01:54'),
	(326, 'deleted', 'transaction', 133, 1, '{"type": "Purchase", "amount": 3400000, "currency_id": 1}', '2025-10-27 22:01:56'),
	(327, 'deleted', 'transaction', 136, 1, '{"type": "Purchase", "amount": 3400000, "currency_id": 1}', '2025-10-27 22:01:59'),
	(328, 'created', 'transaction', 137, 1, '{"type": "Purchase", "amount": 3400000, "currency_id": 1}', '2025-10-27 22:02:13'),
	(329, 'created', 'transaction', 138, 1, '{"type": "Purchase", "amount": 2500000, "currency_id": 1}', '2025-10-27 22:09:32'),
	(330, 'created', 'transaction', 139, 1, '{"type": "Purchase", "amount": 2500000, "currency_id": 1}', '2025-10-27 22:09:45'),
	(331, 'created', 'transaction', 140, 1, '{"type": "Purchase", "amount": 3032500, "currency_id": 1}', '2025-10-27 22:16:33'),
	(333, 'created', 'transaction', 142, 1, '{"type": "Purchase", "amount": 30000000, "currency_id": 1}', '2025-10-27 22:21:28'),
	(334, 'created', 'transaction', 143, 1, '{"type": "Purchase", "amount": 30000000, "currency_id": 1}', '2025-10-27 22:34:11'),
	(335, 'deleted', 'transaction', 143, 1, '{"type": "Purchase", "amount": 30000000, "currency_id": 1}', '2025-10-27 22:38:27'),
	(336, 'deleted', 'transaction', 142, 1, '{"type": "Purchase", "amount": 30000000, "currency_id": 1}', '2025-10-27 22:38:32'),
	(339, 'created', 'transaction', 146, 1, '{"type": "Purchase", "amount": 3000000, "currency_id": 1}', '2025-10-27 22:43:14'),
	(340, 'deleted', 'transaction', 146, 1, '{"type": "Purchase", "amount": 3000000, "currency_id": 1}', '2025-10-27 22:43:27'),
	(342, 'created', 'transaction', 148, 1, '{"type": "Purchase", "amount": 2500000, "currency_id": 1}', '2025-10-27 23:07:52'),
	(343, 'deleted', 'transaction', 148, 1, '{"type": "Purchase", "amount": 2500000, "currency_id": 1}', '2025-10-27 23:14:15'),
	(344, 'created', 'transaction', 149, 1, '{"type": "Purchase", "amount": 2750000, "currency_id": 1}', '2025-11-05 10:51:40'),
	(349, 'created', 'transaction', 154, 1, '{"type": "Purchase", "amount": 3850000, "currency_id": 1}', '2025-11-05 17:57:36');

-- Dumping structure for table xau2.categories
CREATE TABLE IF NOT EXISTS `categories` (
  `CategoryID` int NOT NULL AUTO_INCREMENT,
  `CategoryName` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `CategoryType` enum('Purity','ProductType') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `BuyPricePerGram` decimal(10,2) DEFAULT NULL,
  `SellPricePerGram` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`CategoryID`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau2.categories: ~7 rows (approximately)
INSERT INTO `categories` (`CategoryID`, `CategoryName`, `CategoryType`, `BuyPricePerGram`, `SellPricePerGram`) VALUES
	(1, 'عيار 24 - 925', 'Purity', 65000.00, 70000.00),
	(2, 'عيار 21 - 875', 'Purity', 60000.00, 65000.00),
	(3, 'عيار 18 - 750', 'Purity', 55000.00, 60000.00),
	(6, 'خواتم', 'ProductType', NULL, NULL),
	(11, 'اخراص', 'ProductType', NULL, NULL),
	(12, 'كسر', 'ProductType', NULL, NULL),
	(13, 'دبل', 'ProductType', NULL, NULL),
	(14, 'كفوف', 'ProductType', NULL, NULL);

-- Dumping structure for table xau2.currencies
CREATE TABLE IF NOT EXISTS `currencies` (
  `CurrencyID` int NOT NULL AUTO_INCREMENT,
  `CurrencyCode` varchar(5) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `CurrencyName` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `IsDefault` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`CurrencyID`),
  UNIQUE KEY `CurrencyCode` (`CurrencyCode`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau2.currencies: ~3 rows (approximately)
INSERT INTO `currencies` (`CurrencyID`, `CurrencyCode`, `CurrencyName`, `IsDefault`) VALUES
	(1, 'YER', 'ريال يمني', 1),
	(2, 'SAR', 'سعودي', 0),
	(3, 'USD', 'دولار امريكي', 0),
	(4, 'FRF', 'فرانسي', 0);

-- Dumping structure for table xau2.exchange_rates
CREATE TABLE IF NOT EXISTS `exchange_rates` (
  `id` int NOT NULL AUTO_INCREMENT,
  `from_currency_id` int NOT NULL,
  `to_currency_id` int NOT NULL,
  `rate` decimal(18,8) NOT NULL,
  `min_rate` decimal(18,8) DEFAULT NULL,
  `max_rate` decimal(18,8) DEFAULT NULL,
  `rate_date` date NOT NULL,
  `direct_rate` decimal(18,8) DEFAULT NULL,
  `buy_rate` decimal(18,8) DEFAULT NULL,
  `buy_rate_min` decimal(18,8) DEFAULT NULL,
  `buy_rate_max` decimal(18,8) DEFAULT NULL,
  `sell_rate` decimal(18,8) DEFAULT NULL,
  `sell_rate_min` decimal(18,8) DEFAULT NULL,
  `sell_rate_max` decimal(18,8) DEFAULT NULL,
  `notes` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_daily_rate` (`from_currency_id`,`to_currency_id`,`rate_date`),
  UNIQUE KEY `er_pair_date_unique` (`from_currency_id`,`to_currency_id`,`rate_date`),
  KEY `to_currency_id` (`to_currency_id`),
  CONSTRAINT `exchange_rates_ibfk_1` FOREIGN KEY (`from_currency_id`) REFERENCES `currencies` (`CurrencyID`),
  CONSTRAINT `exchange_rates_ibfk_2` FOREIGN KEY (`to_currency_id`) REFERENCES `currencies` (`CurrencyID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau2.exchange_rates: ~0 rows (approximately)

-- Dumping structure for table xau2.exchange_rate_exceptions
CREATE TABLE IF NOT EXISTS `exchange_rate_exceptions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `from_currency_id` bigint unsigned NOT NULL,
  `to_currency_id` bigint unsigned NOT NULL,
  `transaction_date` date NOT NULL,
  `type` enum('buy','sell') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `entered_rate` decimal(18,8) NOT NULL,
  `allowed_min` decimal(18,8) DEFAULT NULL,
  `allowed_max` decimal(18,8) DEFAULT NULL,
  `cashier_user_id` bigint unsigned NOT NULL,
  `approver_user_id` bigint unsigned NOT NULL,
  `note` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau2.exchange_rate_exceptions: ~0 rows (approximately)

-- Dumping structure for table xau2.gl_entries
CREATE TABLE IF NOT EXISTS `gl_entries` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `entry_no` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `entry_date` date NOT NULL,
  `description` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `currency_id` int NOT NULL DEFAULT '1',
  `total_debit` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `total_credit` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `status` enum('draft','posted') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `posted_at` timestamp NULL DEFAULT NULL,
  `created_by` int NOT NULL,
  `source_type` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `gl_entries_entry_no_unique` (`entry_no`),
  KEY `gl_entries_entry_date_index` (`entry_date`),
  KEY `gl_entries_status_index` (`status`),
  KEY `gl_entries_currency_id_index` (`currency_id`),
  KEY `gl_entries_created_by_foreign` (`created_by`),
  CONSTRAINT `gl_entries_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`UserID`),
  CONSTRAINT `gl_entries_currency_id_foreign` FOREIGN KEY (`currency_id`) REFERENCES `currencies` (`CurrencyID`)
) ENGINE=InnoDB AUTO_INCREMENT=198 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau2.gl_entries: ~2 rows (approximately)
INSERT INTO `gl_entries` (`id`, `entry_no`, `entry_date`, `description`, `currency_id`, `total_debit`, `total_credit`, `status`, `posted_at`, `created_by`, `source_type`, `source_id`, `created_at`, `updated_at`) VALUES
	(191, 'PUR-20251105135140', '2025-11-05', 'فاتورة مشتريات ذهب جديد', 1, 2750000.0000, 2750000.0000, 'posted', '2025-11-05 10:51:41', 1, 'purchase', 149, '2025-11-05 10:51:40', '2025-11-05 10:51:41'),
	(196, 'PUR-20251105205736', '2025-11-05', 'فاتورة مشتريات ذهب جديد', 1, 3850000.0000, 3850000.0000, 'posted', '2025-11-05 17:57:36', 1, 'purchase', 154, '2025-11-05 17:57:36', '2025-11-05 17:57:36');

-- Dumping structure for table xau2.gl_entry_lines
CREATE TABLE IF NOT EXISTS `gl_entry_lines` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `entry_id` bigint unsigned NOT NULL,
  `account_id` int NOT NULL,
  `line_no` int unsigned NOT NULL DEFAULT '1',
  `debit` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `credit` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `memo` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `gl_entry_lines_entry_id_index` (`entry_id`),
  KEY `gl_entry_lines_account_id_index` (`account_id`),
  CONSTRAINT `gl_entry_lines_entry_id_foreign` FOREIGN KEY (`entry_id`) REFERENCES `gl_entries` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=144 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau2.gl_entry_lines: ~4 rows (approximately)
INSERT INTO `gl_entry_lines` (`id`, `entry_id`, `account_id`, `line_no`, `debit`, `credit`, `memo`, `created_at`, `updated_at`) VALUES
	(130, 191, 121, 1, 2750000.0000, 0.0000, 'قيمة بضاعة مشتراة - ذهب جديد', '2025-11-05 10:51:40', '2025-11-05 10:51:40'),
	(131, 191, 562, 2, 0.0000, 2750000.0000, 'دفعة نقدية للمورد', '2025-11-05 10:51:40', '2025-11-05 10:51:40'),
	(140, 196, 121, 1, 3850000.0000, 0.0000, 'قيمة بضاعة مشتراة - ذهب جديد', '2025-11-05 17:57:36', '2025-11-05 17:57:36'),
	(141, 196, 562, 2, 0.0000, 3850000.0000, 'دفعة نقدية للمورد', '2025-11-05 17:57:36', '2025-11-05 17:57:36');

-- Dumping structure for table xau2.gold_prices
CREATE TABLE IF NOT EXISTS `gold_prices` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `price_date` date NOT NULL,
  `category_id` int NOT NULL,
  `buy_price_per_gram` decimal(12,2) DEFAULT NULL,
  `sell_price_per_gram` decimal(12,2) DEFAULT NULL,
  `user_id` int NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_gold_prices_date_category` (`price_date`,`category_id`),
  KEY `idx_gold_prices_category_date` (`category_id`,`price_date`),
  KEY `gold_prices_user_id_foreign` (`user_id`),
  KEY `idx_gold_prices_cat_date` (`category_id`,`price_date`),
  CONSTRAINT `gold_prices_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`CategoryID`) ON DELETE CASCADE,
  CONSTRAINT `gold_prices_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`UserID`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau2.gold_prices: ~8 rows (approximately)
INSERT INTO `gold_prices` (`id`, `price_date`, `category_id`, `buy_price_per_gram`, `sell_price_per_gram`, `user_id`, `created_at`) VALUES
	(1, '2025-09-07', 2, 50000.00, 51000.00, 1, '2025-09-07 00:08:26'),
	(3, '2025-09-09', 3, 45000.00, 47000.00, 1, '2025-09-09 00:55:41'),
	(4, '2025-09-09', 1, 47000.00, 50000.00, 1, '2025-09-09 00:55:51'),
	(5, '2025-09-19', 1, 15000.00, 15500.00, 1, '2025-09-19 20:06:43'),
	(6, '2025-09-19', 2, 50000.00, 55000.00, 1, '2025-09-19 20:06:43'),
	(7, '2025-09-19', 3, 11200.00, 11700.00, 1, '2025-09-19 20:06:43'),
	(9, '2025-10-25', 3, 55000.00, 65000.00, 1, '2025-10-25 20:16:58'),
	(10, '2025-10-25', 2, 60000.00, 65000.00, 1, '2025-10-25 20:17:06'),
	(11, '2025-10-25', 1, 65000.00, 70000.00, 1, '2025-10-25 20:17:15');

-- Dumping structure for table xau2.gold_price_predictions
CREATE TABLE IF NOT EXISTS `gold_price_predictions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `prediction_date` date NOT NULL,
  `price_per_gram` decimal(10,2) NOT NULL,
  `karat` enum('18','21','22','24') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `currency` varchar(3) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `price_ounce_usd` decimal(10,2) DEFAULT NULL,
  `gold_pound_price` decimal(10,2) DEFAULT NULL,
  `prediction_source` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'AI_MODEL',
  `days_ahead` int NOT NULL,
  `metadata` json DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `gold_price_predictions_prediction_date_karat_currency_index` (`prediction_date`,`karat`,`currency`),
  KEY `gold_price_predictions_created_at_index` (`created_at`),
  KEY `gold_price_predictions_days_ahead_index` (`days_ahead`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau2.gold_price_predictions: ~0 rows (approximately)

-- Dumping structure for table xau2.grouppermissions
CREATE TABLE IF NOT EXISTS `grouppermissions` (
  `GroupID` int NOT NULL,
  `PermissionID` int NOT NULL,
  PRIMARY KEY (`GroupID`,`PermissionID`),
  KEY `PermissionID` (`PermissionID`),
  CONSTRAINT `grouppermissions_ibfk_1` FOREIGN KEY (`GroupID`) REFERENCES `usergroups` (`GroupID`) ON DELETE CASCADE,
  CONSTRAINT `grouppermissions_ibfk_2` FOREIGN KEY (`PermissionID`) REFERENCES `permissions` (`PermissionID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau2.grouppermissions: ~56 rows (approximately)
INSERT INTO `grouppermissions` (`GroupID`, `PermissionID`) VALUES
	(2, 1),
	(2, 2),
	(3, 2),
	(2, 3),
	(3, 3),
	(2, 4),
	(3, 4),
	(2, 5),
	(3, 5),
	(2, 6),
	(3, 6),
	(2, 7),
	(3, 7),
	(2, 8),
	(3, 8),
	(2, 9),
	(3, 9),
	(2, 10),
	(2, 11),
	(2, 12),
	(2, 13),
	(2, 14),
	(2, 15),
	(2, 16),
	(2, 17),
	(2, 18),
	(2, 19),
	(3, 19),
	(2, 20),
	(3, 20),
	(2, 21),
	(3, 21),
	(2, 22),
	(3, 22),
	(2, 23),
	(3, 23),
	(2, 24),
	(3, 24),
	(2, 25),
	(3, 25),
	(2, 26),
	(3, 26),
	(2, 27),
	(3, 27),
	(2, 28),
	(3, 28),
	(2, 29),
	(3, 29),
	(2, 30),
	(3, 30),
	(2, 31),
	(3, 31),
	(2, 32),
	(3, 32),
	(2, 33),
	(3, 33);

-- Dumping structure for table xau2.inventory_items
CREATE TABLE IF NOT EXISTS `inventory_items` (
  `ItemID` int NOT NULL AUTO_INCREMENT,
  `ItemCode` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ProductID` int NOT NULL,
  `PurityID` int unsigned DEFAULT NULL,
  `WarehouseID` int NOT NULL,
  `TotalWeight` decimal(10,3) NOT NULL,
  `PiecesCount` int unsigned DEFAULT '1',
  `StoneWeight` decimal(10,3) NOT NULL DEFAULT '0.000',
  `NetGoldWeight` decimal(10,3) GENERATED ALWAYS AS ((`TotalWeight` - `StoneWeight`)) STORED,
  `LaborCost` decimal(10,2) NOT NULL,
  `StonePrice` decimal(10,2) NOT NULL DEFAULT '0.00',
  `Status` enum('Available','Sold','Returned','Deleted') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Available',
  `DateAdded` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cost_price` decimal(18,2) DEFAULT NULL,
  PRIMARY KEY (`ItemID`),
  UNIQUE KEY `ItemCode` (`ItemCode`),
  KEY `ProductID` (`ProductID`),
  KEY `WarehouseID` (`WarehouseID`),
  KEY `idx_inventory_items_wh_status` (`WarehouseID`,`Status`),
  KEY `idx_inventory_items_itemcode` (`ItemCode`),
  CONSTRAINT `fk_item_product` FOREIGN KEY (`ProductID`) REFERENCES `products` (`ProductID`) ON DELETE CASCADE,
  CONSTRAINT `fk_item_warehouse` FOREIGN KEY (`WarehouseID`) REFERENCES `warehouses` (`WarehouseID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=98 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau2.inventory_items: ~4 rows (approximately)
INSERT INTO `inventory_items` (`ItemID`, `ItemCode`, `ProductID`, `PurityID`, `WarehouseID`, `TotalWeight`, `PiecesCount`, `StoneWeight`, `LaborCost`, `StonePrice`, `Status`, `DateAdded`, `cost_price`) VALUES
	(88, 'ITEM-000001', 4, NULL, 1, 50.000, 1, 0.000, 0.00, 0.00, 'Deleted', '2025-10-28 01:43:14', 3000000.00),
	(90, 'ITEM-000002', 1, NULL, 1, 50.000, 1, 0.000, 0.00, 0.00, 'Deleted', '2025-10-28 02:07:52', 2500000.00),
	(91, 'ITEM-000003', 4, NULL, 1, 50.000, 1, 0.000, 0.00, 0.00, 'Available', '2025-11-05 13:51:40', 2750000.00),
	(96, 'ITEM-000004', 4, NULL, 1, 70.000, 1, 0.000, 0.00, 0.00, 'Available', '2025-11-05 20:57:36', 3850000.00);

-- Dumping structure for table xau2.journal_entries
CREATE TABLE IF NOT EXISTS `journal_entries` (
  `EntryID` bigint unsigned NOT NULL AUTO_INCREMENT,
  `EntryNumber` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `EntryDate` date NOT NULL,
  `Description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `Reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `TotalDebit` decimal(15,2) NOT NULL DEFAULT '0.00',
  `TotalCredit` decimal(15,2) NOT NULL DEFAULT '0.00',
  `CreatedBy` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`EntryID`),
  UNIQUE KEY `journal_entries_entrynumber_unique` (`EntryNumber`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau2.journal_entries: ~0 rows (approximately)

-- Dumping structure for table xau2.journal_entry_details
CREATE TABLE IF NOT EXISTS `journal_entry_details` (
  `DetailID` bigint unsigned NOT NULL AUTO_INCREMENT,
  `EntryID` bigint unsigned NOT NULL,
  `AccountID` bigint unsigned NOT NULL,
  `DebitAmount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `CreditAmount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `Description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`DetailID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau2.journal_entry_details: ~0 rows (approximately)

-- Dumping structure for table xau2.migrations
CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau2.migrations: ~12 rows (approximately)
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
	(1, '2025_09_07_100021_create_gl_entries_and_lines_tables', 1),
	(2, '2025_09_07_130000_unify_gl_lines_fk_to_accounts', 2),
	(3, '2025_09_07_140000_drop_chart_accounts_table', 3),
	(5, '2025_09_13_015515_create_ai_predictions_table', 4),
	(6, '2025_09_13_015711_create_ai_model_performance_table', 4),
	(7, '2025_09_13_024649_create_ai_gold_prices_table', 5),
	(8, '2025_09_13_033940_create_live_monitoring_tables', 6),
	(9, '2024_01_15_000001_create_ai_predictions_table', 7),
	(10, '2024_01_15_000002_create_ai_settings_table', 7),
	(11, '2025_09_15_fix_ai_predictions_decimal_precision', 8),
	(12, '2024_01_01_000001_create_test_tables', 9),
	(13, '2025_09_19_214906_create_gold_price_predictions_table', 9);

-- Dumping structure for table xau2.payments
CREATE TABLE IF NOT EXISTS `payments` (
  `PaymentID` int NOT NULL AUTO_INCREMENT,
  `PaymentNumber` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `TransactionID` int DEFAULT NULL,
  `FromAccountID` int NOT NULL,
  `ToAccountID` int NOT NULL,
  `PaymentDate` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `Amount` decimal(15,2) NOT NULL,
  `CurrencyID` int NOT NULL,
  `Description` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `UserID` int NOT NULL,
  PRIMARY KEY (`PaymentID`),
  UNIQUE KEY `PaymentNumber_UNIQUE` (`PaymentNumber`),
  KEY `TransactionID` (`TransactionID`),
  KEY `FromAccountID` (`FromAccountID`),
  KEY `ToAccountID` (`ToAccountID`),
  KEY `payments_fk_currency` (`CurrencyID`),
  KEY `payments_fk_user` (`UserID`),
  CONSTRAINT `payments_fk_currency` FOREIGN KEY (`CurrencyID`) REFERENCES `currencies` (`CurrencyID`),
  CONSTRAINT `payments_fk_from` FOREIGN KEY (`FromAccountID`) REFERENCES `accounts` (`AccountID`),
  CONSTRAINT `payments_fk_to` FOREIGN KEY (`ToAccountID`) REFERENCES `accounts` (`AccountID`),
  CONSTRAINT `payments_fk_transaction` FOREIGN KEY (`TransactionID`) REFERENCES `transactions` (`TransactionID`) ON DELETE SET NULL,
  CONSTRAINT `payments_fk_user` FOREIGN KEY (`UserID`) REFERENCES `users` (`UserID`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau2.payments: ~0 rows (approximately)

-- Dumping structure for table xau2.permissions
CREATE TABLE IF NOT EXISTS `permissions` (
  `PermissionID` int NOT NULL AUTO_INCREMENT,
  `PermissionName` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `Description` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`PermissionID`),
  UNIQUE KEY `PermissionName` (`PermissionName`)
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau2.permissions: ~33 rows (approximately)
INSERT INTO `permissions` (`PermissionID`, `PermissionName`, `Description`) VALUES
	(1, 'View_Dashboard', 'عرض لوحة التحكم'),
	(2, 'Access_Transactions', 'الوصول للمعاملات'),
	(3, 'Create_Sale_Invoice', 'إنشاء فاتورة بيع'),
	(4, 'Create_Purchase_Invoice', 'إنشاء فاتورة شراء'),
	(5, 'Transactions_Create', 'تسجيل معاملة جديدة'),
	(6, 'Transactions_Delete', 'حذف معاملة'),
	(7, 'Receive_Payments', 'استلام الدفعات'),
	(8, 'Payments_Create', 'إنشاء دفعة جديدة'),
	(9, 'Payments_Delete', 'حذف دفعة'),
	(10, 'Manage_Products', 'إدارة المنتجات'),
	(11, 'Manage_Inventory', 'إدارة المخزون'),
	(12, 'Inventory_Create', 'إضافة منتج للمخزون'),
	(13, 'Inventory_Edit', 'تعديل منتج في المخزون'),
	(14, 'Inventory_Delete', 'حذف منتج من المخزون'),
	(15, 'Manage_Accounts', 'إدارة الحسابات'),
	(16, 'Accounts_Create', 'إنشاء حساب جديد'),
	(17, 'Accounts_Edit', 'تعديل حساب'),
	(18, 'Accounts_Delete', 'حذف حساب'),
	(19, 'View_Financial_Reports', 'عرض التقارير المالية'),
	(20, 'Manage_Users', 'إدارة المستخدمين'),
	(21, 'Manage_Settings', 'إدارة إعدادات النظام'),
	(22, 'Users_Create', 'إضافة مستخدم جديد'),
	(23, 'Users_Edit', 'تعديل مستخدم'),
	(24, 'Users_Delete', 'حذف مستخدم'),
	(25, 'Roles_Create', 'إنشاء مجموعة جديدة'),
	(26, 'Roles_Edit', 'تعديل مجموعة'),
	(27, 'Roles_Delete', 'حذف مجموعة'),
	(28, 'Currencies_Create', 'إضافة عملة جديدة'),
	(29, 'Currencies_Edit', 'تعديل عملة'),
	(30, 'Currencies_Delete', 'حذف عملة'),
	(31, 'Categories_Create', 'إضافة تصنيف جديد'),
	(32, 'Categories_Edit', 'تعديل تصنيف'),
	(33, 'Categories_Delete', 'حذف تصنيف');

-- Dumping structure for table xau2.personal_access_tokens
CREATE TABLE IF NOT EXISTS `personal_access_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tokenable_id` bigint unsigned NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `abilities` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau2.personal_access_tokens: ~0 rows (approximately)
INSERT INTO `personal_access_tokens` (`id`, `tokenable_type`, `tokenable_id`, `name`, `token`, `abilities`, `last_used_at`, `expires_at`, `created_at`, `updated_at`) VALUES
	(1, 'App\\Models\\User', 1, 'Developer Dashboard Token', '5d90b4fdb1d3c8a6ad2a9e5ec4a6787f88205df3db42bdd6b5f037b443e0c634', '["*"]', '2025-09-20 17:19:39', NULL, '2025-09-20 16:38:18', '2025-09-20 17:19:39');

-- Dumping structure for table xau2.products
CREATE TABLE IF NOT EXISTS `products` (
  `ProductID` int NOT NULL AUTO_INCREMENT,
  `ProductName` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ProductCode` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ProductTypeID` int NOT NULL,
  `PurityID` int NOT NULL,
  `DefaultLaborCost` decimal(10,2) NOT NULL DEFAULT '0.00',
  `DefaultStonePrice` decimal(10,2) NOT NULL DEFAULT '0.00',
  `IsActive` tinyint NOT NULL DEFAULT '1',
  PRIMARY KEY (`ProductID`),
  UNIQUE KEY `uq_product_code` (`ProductCode`),
  KEY `ProductTypeID` (`ProductTypeID`),
  KEY `PurityID` (`PurityID`),
  KEY `idx_products_name` (`ProductName`),
  CONSTRAINT `fk_product_purity` FOREIGN KEY (`PurityID`) REFERENCES `categories` (`CategoryID`) ON DELETE RESTRICT,
  CONSTRAINT `fk_product_type` FOREIGN KEY (`ProductTypeID`) REFERENCES `categories` (`CategoryID`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau2.products: ~5 rows (approximately)
INSERT INTO `products` (`ProductID`, `ProductName`, `ProductCode`, `ProductTypeID`, `PurityID`, `DefaultLaborCost`, `DefaultStonePrice`, `IsActive`) VALUES
	(1, 'خاتم يمني', '12345', 6, 1, 0.00, 0.00, 1),
	(4, 'خاتم مصري', NULL, 6, 2, 0.00, 0.00, 1),
	(7, 'فصوص خام', NULL, 12, 2, 0.00, 0.00, 1),
	(8, 'فصوص خام', NULL, 12, 1, 0.00, 0.00, 1),
	(9, 'كف', NULL, 14, 2, 0.00, 0.00, 1);

-- Dumping structure for table xau2.purchases
CREATE TABLE IF NOT EXISTS `purchases` (
  `PurchaseID` bigint unsigned NOT NULL AUTO_INCREMENT,
  `PurchaseNumber` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `SupplierID` bigint unsigned NOT NULL,
  `PurchaseDate` date NOT NULL,
  `TotalAmount` decimal(15,2) NOT NULL,
  `PaidAmount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `Status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `Notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `CreatedBy` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`PurchaseID`),
  UNIQUE KEY `purchases_purchasenumber_unique` (`PurchaseNumber`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau2.purchases: ~0 rows (approximately)

-- Dumping structure for table xau2.sales
CREATE TABLE IF NOT EXISTS `sales` (
  `SaleID` bigint unsigned NOT NULL AUTO_INCREMENT,
  `SaleNumber` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `CustomerID` bigint unsigned NOT NULL,
  `SaleDate` date NOT NULL,
  `TotalAmount` decimal(15,2) NOT NULL,
  `PaidAmount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `Status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `Notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `CreatedBy` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`SaleID`),
  UNIQUE KEY `sales_salenumber_unique` (`SaleNumber`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau2.sales: ~0 rows (approximately)

-- Dumping structure for table xau2.scrap_gold_log
CREATE TABLE IF NOT EXISTS `scrap_gold_log` (
  `LogID` int NOT NULL AUTO_INCREMENT,
  `TransactionID` int DEFAULT NULL,
  `AccountID` int NOT NULL,
  `LogDate` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `PurityID` int NOT NULL,
  `Weight` decimal(10,3) NOT NULL,
  `BuyPricePerGram` decimal(10,2) NOT NULL,
  `TotalValue` decimal(12,2) NOT NULL,
  `Notes` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `UserID` int NOT NULL,
  PRIMARY KEY (`LogID`),
  KEY `AccountID` (`AccountID`),
  KEY `TransactionID` (`TransactionID`),
  KEY `PurityID` (`PurityID`),
  KEY `scrap_fk_user` (`UserID`),
  CONSTRAINT `scrap_fk_account` FOREIGN KEY (`AccountID`) REFERENCES `accounts` (`AccountID`),
  CONSTRAINT `scrap_fk_purity` FOREIGN KEY (`PurityID`) REFERENCES `categories` (`CategoryID`),
  CONSTRAINT `scrap_fk_transaction` FOREIGN KEY (`TransactionID`) REFERENCES `transactions` (`TransactionID`),
  CONSTRAINT `scrap_fk_user` FOREIGN KEY (`UserID`) REFERENCES `users` (`UserID`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau2.scrap_gold_log: ~0 rows (approximately)

-- Dumping structure for table xau2.sessions
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau2.sessions: ~2 rows (approximately)
INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
	('fj68jl0yB3ebdLnOkRGLdgpRYmFTaxNGrn73oVsz', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', 'YTo1OntzOjY6Il90b2tlbiI7czo0MDoibXNybTc5dmhkS2NxRXMyN3FSN1NpU3kyQlJyaGQyNkJPVTV0S2d6NCI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MjI6Imh0dHBzOi8veGF1LnRlc3Qvc2FsZXMiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjM6InVybCI7YTowOnt9czo1MDoibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiO2k6MTt9', 1763214833),
	('zCLe5MYxcdnp64dy7O1Qi1R4QZdHa4LQ211DmSgI', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', 'YTo1OntzOjY6Il90b2tlbiI7czo0MDoiVlJYS01WbFhyNmZzQU00QTVNclEyQUVHTDZpM1VRSGFURTFWZmFJaiI7czozOiJ1cmwiO2E6MDp7fXM6OToiX3ByZXZpb3VzIjthOjE6e3M6MzoidXJsIjtzOjg2OiJodHRwczovL3hhdS50ZXN0L2FwaS9zYWxlcy9zZWFyY2gtaXRlbXM/c2VhcmNoPSVEOCVBRSVEOCVBNyVEOCVBQSVEOSU4NSZ3YXJlaG91c2VfaWQ9MSI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjE7fQ==', 1762391878);

-- Dumping structure for table xau2.system_settings
CREATE TABLE IF NOT EXISTS `system_settings` (
  `key` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau2.system_settings: ~0 rows (approximately)

-- Dumping structure for table xau2.transactiondetails
CREATE TABLE IF NOT EXISTS `transactiondetails` (
  `DetailID` int NOT NULL AUTO_INCREMENT,
  `TransactionID` int NOT NULL,
  `ItemID` int NOT NULL,
  `Quantity` int NOT NULL DEFAULT '1',
  `Weight` decimal(10,3) NOT NULL,
  `GoldPricePerGram` decimal(10,2) NOT NULL,
  `LaborCost` decimal(12,2) NOT NULL,
  `StonePrice` decimal(12,2) NOT NULL,
  `LineTotal` decimal(15,2) NOT NULL,
  `CostAmount` decimal(18,4) DEFAULT NULL,
  PRIMARY KEY (`DetailID`),
  KEY `TransactionID` (`TransactionID`),
  KEY `ItemID` (`ItemID`),
  CONSTRAINT `details_fk_item` FOREIGN KEY (`ItemID`) REFERENCES `inventory_items` (`ItemID`),
  CONSTRAINT `details_fk_transaction` FOREIGN KEY (`TransactionID`) REFERENCES `transactions` (`TransactionID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=42 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau2.transactiondetails: ~2 rows (approximately)
INSERT INTO `transactiondetails` (`DetailID`, `TransactionID`, `ItemID`, `Quantity`, `Weight`, `GoldPricePerGram`, `LaborCost`, `StonePrice`, `LineTotal`, `CostAmount`) VALUES
	(35, 149, 91, 1, 50.000, 55000.00, 0.00, 0.00, 2750000.00, NULL),
	(40, 154, 96, 1, 70.000, 55000.00, 0.00, 0.00, 3850000.00, NULL);

-- Dumping structure for table xau2.transactions
CREATE TABLE IF NOT EXISTS `transactions` (
  `TransactionID` int NOT NULL AUTO_INCREMENT,
  `TransactionNumber` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `TransactionType` enum('Sale','Purchase','Expense','ScrapPurchase','SaleReturn','PurchaseReturn') COLLATE utf8mb4_unicode_ci NOT NULL,
  `AccountID` int NOT NULL,
  `TransactionDate` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `CurrencyID` int NOT NULL,
  `TotalAmount` decimal(15,2) NOT NULL,
  `Notes` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `UserID` int NOT NULL,
  `OriginalTransactionID` int DEFAULT NULL,
  PRIMARY KEY (`TransactionID`),
  UNIQUE KEY `TransactionNumber` (`TransactionNumber`),
  KEY `AccountID` (`AccountID`),
  KEY `CurrencyID` (`CurrencyID`),
  KEY `UserID` (`UserID`),
  KEY `OriginalTransactionID` (`OriginalTransactionID`),
  CONSTRAINT `transactions_fk_account` FOREIGN KEY (`AccountID`) REFERENCES `accounts` (`AccountID`),
  CONSTRAINT `transactions_fk_currency` FOREIGN KEY (`CurrencyID`) REFERENCES `currencies` (`CurrencyID`),
  CONSTRAINT `transactions_fk_user` FOREIGN KEY (`UserID`) REFERENCES `users` (`UserID`),
  CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`OriginalTransactionID`) REFERENCES `transactions` (`TransactionID`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=156 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau2.transactions: ~2 rows (approximately)
INSERT INTO `transactions` (`TransactionID`, `TransactionNumber`, `TransactionType`, `AccountID`, `TransactionDate`, `CurrencyID`, `TotalAmount`, `Notes`, `UserID`, `OriginalTransactionID`) VALUES
	(149, 'PUR-2025-0001', 'Purchase', 554, '2025-11-05 00:00:00', 1, 2750000.00, NULL, 1, NULL),
	(154, 'PUR-2025-0002', 'Purchase', 554, '2025-11-05 00:00:00', 1, 3850000.00, NULL, 1, NULL);

-- Dumping structure for table xau2.usergroups
CREATE TABLE IF NOT EXISTS `usergroups` (
  `GroupID` int NOT NULL AUTO_INCREMENT,
  `GroupName` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`GroupID`),
  UNIQUE KEY `GroupName` (`GroupName`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau2.usergroups: ~4 rows (approximately)
INSERT INTO `usergroups` (`GroupID`, `GroupName`) VALUES
	(1, 'ادارة النظام'),
	(2, 'الحسابات'),
	(4, 'الموردين'),
	(3, 'الموظفين');

-- Dumping structure for table xau2.users
CREATE TABLE IF NOT EXISTS `users` (
  `UserID` int NOT NULL AUTO_INCREMENT,
  `FullName` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `Username` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `PasswordHash` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `GroupID` int NOT NULL,
  `IsActive` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`UserID`),
  UNIQUE KEY `Username` (`Username`),
  KEY `GroupID` (`GroupID`),
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`GroupID`) REFERENCES `usergroups` (`GroupID`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau2.users: ~2 rows (approximately)
INSERT INTO `users` (`UserID`, `FullName`, `Username`, `PasswordHash`, `GroupID`, `IsActive`) VALUES
	(1, 'مدير النظام', 'admin', '$2y$12$P9TzJfzVjvENpxJuNcBxLuqNE/aTHXytci1x8AT5xJcyVPFfs3QXi', 1, 1),
	(2, 'بليغ تاج الدين', 'بليغ', '$2y$12$Sd.hhihMYRKWGa7lKyjyYegoEqb4Wb99vFJVMOJLJb/tDWuMSSpNG', 1, 1);

-- Dumping structure for table xau2.vouchers
CREATE TABLE IF NOT EXISTS `vouchers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `voucher_number` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `voucher_type` enum('receipt','payment') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date` date NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `currency` varchar(3) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'SAR',
  `received_from` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `paid_to` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_method` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `account_id` int unsigned NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('active','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau2.vouchers: ~0 rows (approximately)

-- Dumping structure for table xau2.warehouses
CREATE TABLE IF NOT EXISTS `warehouses` (
  `WarehouseID` int NOT NULL AUTO_INCREMENT,
  `WarehouseName` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `IsDefault` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`WarehouseID`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau2.warehouses: ~2 rows (approximately)
INSERT INTO `warehouses` (`WarehouseID`, `WarehouseName`, `IsDefault`) VALUES
	(1, 'المخزن الرئيسي', 1),
	(2, 'مخزن الكسر', 0);

-- Dumping structure for trigger xau2.trg_accounts_parent_must_be_group
SET @OLDTMP_SQL_MODE=@@SQL_MODE, SQL_MODE='ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';
DELIMITER //
CREATE TRIGGER `trg_accounts_parent_must_be_group` BEFORE INSERT ON `accounts` FOR EACH ROW BEGIN
  -- كل الـ DECLARE لازم تكون أول شيء بعد BEGIN
  DECLARE p_is_group TINYINT;

  IF NEW.ParentAccountID IS NOT NULL THEN
    SELECT a.is_group
      INTO p_is_group
      FROM accounts a
      WHERE a.AccountID = NEW.ParentAccountID;

    -- لو الأب غير موجود سيرجع NULL
    IF p_is_group IS NULL THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Parent account does not exist.';
    ELSEIF p_is_group = 0 THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Parent must be a group (is_group=1).';
    END IF;
  END IF;
END//
DELIMITER ;
SET SQL_MODE=@OLDTMP_SQL_MODE;

-- Dumping structure for trigger xau2.trg_accounts_parent_must_be_group_upd
SET @OLDTMP_SQL_MODE=@@SQL_MODE, SQL_MODE='ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';
DELIMITER //
CREATE TRIGGER `trg_accounts_parent_must_be_group_upd` BEFORE UPDATE ON `accounts` FOR EACH ROW BEGIN
  DECLARE p_is_group2 TINYINT;

  -- تحقق فقط لو تغير الـ Parent أو أصبح غير NULL
  IF NEW.ParentAccountID IS NOT NULL AND NEW.ParentAccountID <> OLD.ParentAccountID THEN
    SELECT a.is_group
      INTO p_is_group2
      FROM accounts a
      WHERE a.AccountID = NEW.ParentAccountID;

    IF p_is_group2 IS NULL THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Parent account does not exist.';
    ELSEIF p_is_group2 = 0 THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Parent must be a group (is_group=1).';
    END IF;
  END IF;
END//
DELIMITER ;
SET SQL_MODE=@OLDTMP_SQL_MODE;

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
