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


-- Dumping database structure for xau1
CREATE DATABASE IF NOT EXISTS `xau1` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;
USE `xau1`;

-- Dumping structure for table xau1.accounts
CREATE TABLE IF NOT EXISTS `accounts` (
  `AccountID` int NOT NULL AUTO_INCREMENT,
  `AccountName` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `AccountType` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `Identifier` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `IsActive` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`AccountID`),
  KEY `idx_accounts_type_active` (`AccountType`,`IsActive`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau1.accounts: ~5 rows (approximately)
INSERT INTO `accounts` (`AccountID`, `AccountName`, `AccountType`, `Identifier`, `IsActive`) VALUES
	(1, 'الصندوق الرئيسي', 'Cashbox', NULL, 1),
	(2, 'عميل نقدي', 'Customer', NULL, 1),
	(8, 'بليغ تاج', 'Supplier', NULL, 1),
	(10, 'صندوق بليغ', 'Cashbox', NULL, 1),
	(11, 'خليل الخولاني', 'Customer', NULL, 1);

-- Dumping structure for table xau1.account_balances
CREATE TABLE IF NOT EXISTS `account_balances` (
  `AccountID` int NOT NULL,
  `CurrencyID` int NOT NULL,
  `CurrentBalance` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`AccountID`,`CurrencyID`),
  KEY `CurrencyID` (`CurrencyID`),
  KEY `idx_acc_bal_updated` (`updated_at`),
  CONSTRAINT `account_balances_ibfk_1` FOREIGN KEY (`AccountID`) REFERENCES `accounts` (`AccountID`) ON DELETE CASCADE,
  CONSTRAINT `account_balances_ibfk_2` FOREIGN KEY (`CurrencyID`) REFERENCES `currencies` (`CurrencyID`) ON DELETE CASCADE,
  CONSTRAINT `chk_acc_bal_nonneg` CHECK ((`CurrentBalance` >= -(999999999999.9999)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau1.account_balances: ~11 rows (approximately)
INSERT INTO `account_balances` (`AccountID`, `CurrencyID`, `CurrentBalance`, `created_at`, `updated_at`) VALUES
	(1, 1, 100000.0000, NULL, '2025-08-29 12:02:28'),
	(1, 2, 0.0000, NULL, '2025-08-28 18:32:52'),
	(1, 3, 0.0000, NULL, '2025-08-28 20:49:38'),
	(2, 1, 250000.0000, NULL, '2025-08-29 12:02:28'),
	(2, 2, 0.0000, '2025-08-28 18:32:52', '2025-08-28 18:32:52'),
	(2, 3, 0.0000, NULL, '2025-08-28 20:49:38'),
	(8, 1, 140000.0000, '2025-08-29 12:33:55', '2025-08-29 17:44:48'),
	(10, 1, -90000.0000, '2025-08-28 18:27:49', '2025-08-29 17:24:50'),
	(10, 2, 0.0000, '2025-08-28 18:27:49', '2025-08-28 18:27:49'),
	(10, 3, 0.0000, '2025-08-28 18:27:49', '2025-08-28 18:32:26'),
	(11, 1, 540000.0000, '2025-08-29 12:30:51', '2025-08-29 17:24:50');

-- Dumping structure for table xau1.audit_logs
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `action` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `meta` json DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `audit_logs_model_model_id_index` (`model`,`model_id`),
  KEY `audit_logs_action_index` (`action`),
  KEY `audit_logs_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau1.audit_logs: ~0 rows (approximately)

-- Dumping structure for table xau1.categories
CREATE TABLE IF NOT EXISTS `categories` (
  `CategoryID` int NOT NULL AUTO_INCREMENT,
  `CategoryName` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`CategoryID`),
  UNIQUE KEY `CategoryName` (`CategoryName`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau1.categories: ~0 rows (approximately)
INSERT INTO `categories` (`CategoryID`, `CategoryName`) VALUES
	(1, 'خواتم'),
	(2, 'ساعات');

-- Dumping structure for table xau1.currencies
CREATE TABLE IF NOT EXISTS `currencies` (
  `CurrencyID` int NOT NULL AUTO_INCREMENT,
  `CurrencyCode` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL,
  `CurrencyName` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `IsDefault` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`CurrencyID`),
  UNIQUE KEY `CurrencyCode` (`CurrencyCode`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau1.currencies: ~3 rows (approximately)
INSERT INTO `currencies` (`CurrencyID`, `CurrencyCode`, `CurrencyName`, `IsDefault`) VALUES
	(1, 'YER', 'ريال يمني', 1),
	(2, 'SAR', 'ريال سعودي', 0),
	(3, 'USD', 'دولار أمريكي', 0);

-- Dumping structure for table xau1.exchange_rates
CREATE TABLE IF NOT EXISTS `exchange_rates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `base_currency_id` int NOT NULL,
  `quote_currency_id` int NOT NULL,
  `rate` decimal(20,8) NOT NULL,
  `sell_price` decimal(20,8) DEFAULT NULL,
  `sell_min` decimal(20,8) DEFAULT NULL,
  `sell_max` decimal(20,8) DEFAULT NULL,
  `buy_price` decimal(20,8) DEFAULT NULL,
  `buy_min` decimal(20,8) DEFAULT NULL,
  `buy_max` decimal(20,8) DEFAULT NULL,
  `rate_date` date NOT NULL,
  `source` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_manual` tinyint(1) NOT NULL DEFAULT '1',
  `notes` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_exrates_pair_date` (`base_currency_id`,`quote_currency_id`,`rate_date`),
  KEY `idx_exrates_date` (`rate_date`),
  KEY `idx_exrates_pair` (`base_currency_id`,`quote_currency_id`),
  KEY `fk_exrates_quote` (`quote_currency_id`),
  KEY `idx_exrates_created_by` (`created_by`),
  CONSTRAINT `fk_exrates_base` FOREIGN KEY (`base_currency_id`) REFERENCES `currencies` (`CurrencyID`) ON DELETE CASCADE,
  CONSTRAINT `fk_exrates_quote` FOREIGN KEY (`quote_currency_id`) REFERENCES `currencies` (`CurrencyID`) ON DELETE CASCADE,
  CONSTRAINT `chk_exrates_rate_positive` CHECK ((`rate` > 0))
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau1.exchange_rates: ~1 rows (approximately)
INSERT INTO `exchange_rates` (`id`, `base_currency_id`, `quote_currency_id`, `rate`, `sell_price`, `sell_min`, `sell_max`, `buy_price`, `buy_min`, `buy_max`, `rate_date`, `source`, `is_manual`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES
	(2, 3, 1, 535.00000000, 535.00000000, 500.00000000, 600.00000000, 534.50000000, 500.00000000, 600.00000000, '2025-08-30', NULL, 1, NULL, NULL, '2025-08-30 16:18:59', '2025-08-30 16:18:59');

-- Dumping structure for table xau1.grouppermissions
CREATE TABLE IF NOT EXISTS `grouppermissions` (
  `GroupID` int NOT NULL,
  `PermissionID` int NOT NULL,
  PRIMARY KEY (`GroupID`,`PermissionID`),
  KEY `PermissionID` (`PermissionID`),
  CONSTRAINT `grouppermissions_ibfk_1` FOREIGN KEY (`GroupID`) REFERENCES `usergroups` (`GroupID`) ON DELETE CASCADE,
  CONSTRAINT `grouppermissions_ibfk_2` FOREIGN KEY (`PermissionID`) REFERENCES `permissions` (`PermissionID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau1.grouppermissions: ~32 rows (approximately)
INSERT INTO `grouppermissions` (`GroupID`, `PermissionID`) VALUES
	(1, 1),
	(2, 1),
	(4, 1),
	(1, 2),
	(1, 3),
	(4, 3),
	(1, 4),
	(2, 4),
	(4, 4),
	(1, 5),
	(4, 5),
	(1, 6),
	(2, 6),
	(1, 7),
	(4, 7),
	(1, 8),
	(4, 8),
	(1, 9),
	(1, 10),
	(1, 23),
	(1, 24),
	(1, 25),
	(1, 26),
	(1, 27),
	(1, 28),
	(1, 29),
	(1, 30),
	(1, 31),
	(1, 32),
	(1, 33),
	(1, 34);

-- Dumping structure for table xau1.inventorylog
CREATE TABLE IF NOT EXISTS `inventorylog` (
  `LogID` int NOT NULL AUTO_INCREMENT,
  `ProductID` int NOT NULL,
  `TransactionID` int DEFAULT NULL,
  `MovementType` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `WeightChange` decimal(12,3) NOT NULL DEFAULT '0.000',
  `UnitChange` int NOT NULL DEFAULT '0',
  `LogDate` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `UserID` int NOT NULL,
  PRIMARY KEY (`LogID`),
  KEY `ProductID` (`ProductID`),
  KEY `UserID` (`UserID`),
  KEY `TransactionID` (`TransactionID`),
  CONSTRAINT `inventorylog_ibfk_1` FOREIGN KEY (`ProductID`) REFERENCES `products` (`ProductID`) ON DELETE CASCADE,
  CONSTRAINT `inventorylog_ibfk_2` FOREIGN KEY (`UserID`) REFERENCES `users` (`UserID`),
  CONSTRAINT `inventorylog_ibfk_3` FOREIGN KEY (`TransactionID`) REFERENCES `transactions` (`TransactionID`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau1.inventorylog: ~4 rows (approximately)
INSERT INTO `inventorylog` (`LogID`, `ProductID`, `TransactionID`, `MovementType`, `WeightChange`, `UnitChange`, `LogDate`, `UserID`) VALUES
	(7, 6, NULL, 'Sale', 1.000, 5, '2025-08-28 23:48:07', 1),
	(8, 6, 9, 'Sale', 0.000, 2, '2025-08-29 15:01:51', 3),
	(9, 6, 10, 'Sale', 5.000, 10, '2025-08-29 20:24:50', 6),
	(10, 6, NULL, 'Purchase', 2.000, 2, '2025-08-29 20:44:48', 6);

-- Dumping structure for table xau1.migrations
CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau1.migrations: ~15 rows (approximately)
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
	(1, '2025_08_29_000005_seed_global_crud_permissions', 1),
	(2, '2025_08_29_000001_add_indexes_core_tables', 2),
	(3, '2025_08_29_000002_add_checks_prevent_negative_and_nonnegative_money', 2),
	(4, '2025_08_29_000003_add_optional_system_settings_table', 2),
	(5, '2025_08_29_000004_seed_permissions_admin_all_and_settings_access', 2),
	(6, '2025_08_29_000006_seed_section_crud_permissions', 2),
	(7, '2025_08_29_000007_seed_settings_and_accounts_crud_permissions', 2),
	(8, '2025_08_29_000008_dedupe_and_unique_permissions_name', 2),
	(9, '2025_08_29_000009_create_audit_logs_table', 3),
	(10, '2025_08_30_000001_create_personal_access_tokens_table', 3),
	(11, '2025_08_30_000010_create_exchange_rates_table', 4),
	(12, '2025_08_30_000012_seed_exchange_rates_permissions', 5),
	(13, '2025_08_30_000011_alter_exchange_rates_add_buy_sell_columns', 6),
	(14, '2025_08_30_000013_add_created_by_to_exchange_rates', 7),
	(15, '2025_08_30_000014_create_sessions_table', 8);

-- Dumping structure for table xau1.payments
CREATE TABLE IF NOT EXISTS `payments` (
  `PaymentID` int NOT NULL AUTO_INCREMENT,
  `PaymentNumber` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `TransactionID` int DEFAULT NULL,
  `FromAccountID` int NOT NULL,
  `ToAccountID` int NOT NULL,
  `PaymentDate` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `Amount` decimal(15,2) NOT NULL,
  `CurrencyID` int NOT NULL,
  `Description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `UserID` int NOT NULL,
  PRIMARY KEY (`PaymentID`),
  UNIQUE KEY `PaymentNumber_UNIQUE` (`PaymentNumber`),
  KEY `TransactionID` (`TransactionID`),
  KEY `FromAccountID` (`FromAccountID`),
  KEY `ToAccountID` (`ToAccountID`),
  KEY `CurrencyID` (`CurrencyID`),
  KEY `UserID` (`UserID`),
  KEY `idx_payments_date` (`PaymentDate`),
  KEY `idx_payments_from` (`FromAccountID`),
  KEY `idx_payments_to` (`ToAccountID`),
  KEY `idx_payments_currency` (`CurrencyID`),
  CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`TransactionID`) REFERENCES `transactions` (`TransactionID`) ON DELETE SET NULL,
  CONSTRAINT `payments_ibfk_2` FOREIGN KEY (`FromAccountID`) REFERENCES `accounts` (`AccountID`),
  CONSTRAINT `payments_ibfk_3` FOREIGN KEY (`ToAccountID`) REFERENCES `accounts` (`AccountID`),
  CONSTRAINT `payments_ibfk_4` FOREIGN KEY (`CurrencyID`) REFERENCES `currencies` (`CurrencyID`),
  CONSTRAINT `payments_ibfk_5` FOREIGN KEY (`UserID`) REFERENCES `users` (`UserID`),
  CONSTRAINT `chk_payments_amount` CHECK ((`Amount` >= 0))
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau1.payments: ~4 rows (approximately)
INSERT INTO `payments` (`PaymentID`, `PaymentNumber`, `TransactionID`, `FromAccountID`, `ToAccountID`, `PaymentDate`, `Amount`, `CurrencyID`, `Description`, `UserID`) VALUES
	(13, 'PAY-000011', 9, 2, 1, '2025-08-29 15:01:51', 70000.00, 1, 'دفعة مقدّمة على فاتورة بيع', 3),
	(14, 'PAY-000014', 9, 2, 1, '2025-08-29 15:02:00', 30000.00, 1, NULL, 3),
	(17, 'PAY-000015', NULL, 10, 8, '2025-08-29 15:38:00', 100000.00, 1, NULL, 1),
	(18, 'PAY-000018', 10, 11, 10, '2025-08-29 20:24:50', 10000.00, 1, 'دفعة مقدّمة على فاتورة بيع', 6);

-- Dumping structure for table xau1.permissions
CREATE TABLE IF NOT EXISTS `permissions` (
  `PermissionID` int NOT NULL AUTO_INCREMENT,
  `PermissionName` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `Description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`PermissionID`),
  UNIQUE KEY `PermissionName` (`PermissionName`),
  UNIQUE KEY `uniq_permissions_name` (`PermissionName`)
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau1.permissions: ~40 rows (approximately)
INSERT INTO `permissions` (`PermissionID`, `PermissionName`, `Description`) VALUES
	(1, 'View_Dashboard', 'عرض لوحة التحكم الرئيسية'),
	(2, 'Manage_Products', 'إدارة المنتجات (إضافة, تعديل, حذف)'),
	(3, 'Manage_Inventory', 'إدارة المخزون (تسوية, جرد)'),
	(4, 'Create_Sale_Invoice', 'إنشاء فاتورة بيع'),
	(5, 'Create_Purchase_Invoice', 'إنشاء فاتورة شراء'),
	(6, 'Receive_Payments', 'استلام دفعات من العملاء'),
	(7, 'Manage_Accounts', 'إدارة الحسابات (العملاء, الموردين, الصناديق)'),
	(8, 'View_Financial_Reports', 'عرض التقارير المالية والأرباح'),
	(9, 'Manage_Users', 'إدارة المستخدمين والصلاحيات'),
	(10, 'Manage_Settings', 'إدارة إعدادات النظام وأسعار الصرف'),
	(11, 'Create_Any', 'Global create permission across modules'),
	(12, 'Edit_Any', 'Global edit permission across modules'),
	(13, 'Delete_Any', 'Global delete permission across modules'),
	(14, 'admin.all', 'Full access to all features'),
	(15, 'settings.access', 'Access to settings pages'),
	(16, 'Inventory_Create', 'Create products in inventory'),
	(17, 'Inventory_Edit', 'Edit products in inventory'),
	(18, 'Inventory_Delete', 'Delete products in inventory'),
	(19, 'Transactions_Create', 'Create sales/purchase transactions'),
	(20, 'Transactions_Delete', 'Delete transactions'),
	(21, 'Payments_Delete', 'Delete payments entries'),
	(22, 'Payments_Create', 'Create payments entries'),
	(23, 'Users_Create', 'Create users'),
	(24, 'Users_Edit', 'Edit users'),
	(25, 'Users_Delete', 'Delete users'),
	(26, 'Roles_Create', 'Create roles/groups'),
	(27, 'Roles_Edit', 'Edit roles/groups'),
	(28, 'Roles_Delete', 'Delete roles/groups'),
	(29, 'Currencies_Create', 'Create currencies'),
	(30, 'Currencies_Edit', 'Edit currencies'),
	(31, 'Currencies_Delete', 'Delete currencies'),
	(32, 'Categories_Create', 'Create categories'),
	(33, 'Categories_Edit', 'Edit categories'),
	(34, 'Categories_Delete', 'Delete categories'),
	(35, 'Accounts_Create', 'Create accounts'),
	(36, 'Accounts_Edit', 'Edit accounts'),
	(37, 'Accounts_Delete', 'Delete accounts'),
	(38, 'ExchangeRates_Create', 'Create exchange rates'),
	(39, 'ExchangeRates_Edit', 'Edit exchange rates'),
	(40, 'ExchangeRates_Delete', 'Delete exchange rates');

-- Dumping structure for table xau1.personal_access_tokens
CREATE TABLE IF NOT EXISTS `personal_access_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `abilities` text COLLATE utf8mb4_unicode_ci,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_user_id_index` (`user_id`),
  KEY `personal_access_tokens_token_index` (`token`),
  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau1.personal_access_tokens: ~0 rows (approximately)

-- Dumping structure for table xau1.products
CREATE TABLE IF NOT EXISTS `products` (
  `ProductID` int NOT NULL AUTO_INCREMENT,
  `ProductCode` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ProductName` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `CategoryID` int NOT NULL,
  `GoldWeight` decimal(10,3) NOT NULL DEFAULT '0.000',
  `Purity` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `StoneWeight` decimal(10,3) NOT NULL DEFAULT '0.000',
  `LaborCost` decimal(12,2) NOT NULL DEFAULT '0.00',
  `StockByWeight` decimal(12,3) NOT NULL DEFAULT '0.000',
  `StockByUnit` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`ProductID`),
  UNIQUE KEY `ProductCode` (`ProductCode`),
  KEY `CategoryID` (`CategoryID`),
  KEY `idx_products_category` (`CategoryID`),
  CONSTRAINT `products_ibfk_1` FOREIGN KEY (`CategoryID`) REFERENCES `categories` (`CategoryID`),
  CONSTRAINT `chk_products_stock_nonneg` CHECK (((`StockByUnit` >= 0) and (`StockByWeight` >= 0)))
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau1.products: ~1 rows (approximately)
INSERT INTO `products` (`ProductID`, `ProductCode`, `ProductName`, `CategoryID`, `GoldWeight`, `Purity`, `StoneWeight`, `LaborCost`, `StockByWeight`, `StockByUnit`) VALUES
	(6, 'KHOATM-21-1CHHZT', 'خواتم 21', 1, 8.000, '21', 5.000, 0.00, 495.000, 38);

-- Dumping structure for table xau1.sessions
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau1.sessions: ~0 rows (approximately)
INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
	('7XsqTR5bvPKwgFIuSeePlSXScDiRZAnMGkm2Rpea', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'YTo1OntzOjY6Il90b2tlbiI7czo0MDoiOXlIYldvWGdkY3NQdUtNZUVVb05tT3E5TnZEWEpSQWtPUEJhSTZCQiI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6Mzg6Imh0dHBzOi8veGF1LnRlc3Qvc2V0dGluZ3Mvcm9sZXMvNC9lZGl0Ijt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czozOiJ1cmwiO2E6MDp7fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjE7fQ==', 1756618174),
	('HvFiRpo2DgEXTxeLOmN2gY96uZiuDbgGFd7fody3', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'YTo1OntzOjY6Il90b2tlbiI7czo0MDoiVVBPdGxQU2xHSk5CVVR1YWd2eGlPOUpRVm84clJnZDI5M3E1VXdHeCI7czozOiJ1cmwiO2E6MDp7fXM6OToiX3ByZXZpb3VzIjthOjE6e3M6MzoidXJsIjtzOjI2OiJodHRwczovL3hhdS50ZXN0L2Rhc2hib2FyZCI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjE7fQ==', 1756587332),
	('T0YvGgBd706ChxRCrrLKWQhGjUiDBgs4nPDHvIFO', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoicUNYT1hQOVdkTWlhTTJaMWNTRWlaMTZLdkJYRFp4OVhITVVnR082MSI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MzM6Imh0dHA6Ly9sb2NhbGhvc3QveGF1L3B1YmxpYy9sb2dpbiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1756618119),
	('VroX6ev17JXn3zBP6GgKsIriAgP0bkyHBYfN7L6j', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'YTo1OntzOjY6Il90b2tlbiI7czo0MDoieGtocDBSd2VQMXJrdlBQdzcxanBweTUyczkwTnhrR2pYQmhPVVoyWiI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MzY6Imh0dHBzOi8veGF1LnRlc3Qvc2V0dGluZ3MvY3VycmVuY2llcyI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6MzoidXJsIjthOjA6e31zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxO30=', 1756601197);

-- Dumping structure for table xau1.system_settings
CREATE TABLE IF NOT EXISTS `system_settings` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau1.system_settings: ~0 rows (approximately)
INSERT INTO `system_settings` (`key`, `value`, `created_at`, `updated_at`) VALUES
	('allow_negative_stock', '0', '2025-08-29 19:10:19', '2025-08-29 19:10:19');

-- Dumping structure for table xau1.transactiondetails
CREATE TABLE IF NOT EXISTS `transactiondetails` (
  `DetailID` int NOT NULL AUTO_INCREMENT,
  `TransactionID` int NOT NULL,
  `ProductID` int NOT NULL,
  `Quantity` int NOT NULL,
  `Weight` decimal(12,3) NOT NULL,
  `UnitPrice` decimal(12,2) NOT NULL,
  `LineTotal` decimal(15,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`DetailID`),
  KEY `TransactionID` (`TransactionID`),
  KEY `ProductID` (`ProductID`),
  CONSTRAINT `transactiondetails_ibfk_1` FOREIGN KEY (`TransactionID`) REFERENCES `transactions` (`TransactionID`) ON DELETE CASCADE,
  CONSTRAINT `transactiondetails_ibfk_2` FOREIGN KEY (`ProductID`) REFERENCES `products` (`ProductID`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau1.transactiondetails: ~3 rows (approximately)
INSERT INTO `transactiondetails` (`DetailID`, `TransactionID`, `ProductID`, `Quantity`, `Weight`, `UnitPrice`, `LineTotal`, `created_at`, `updated_at`) VALUES
	(8, 9, 6, 2, 0.000, 50000.00, 100000.00, '2025-08-29 12:01:51', '2025-08-29 12:01:51'),
	(9, 10, 6, 10, 5.000, 55000.00, 550000.00, '2025-08-29 17:24:50', '2025-08-29 17:24:50');

-- Dumping structure for table xau1.transactions
CREATE TABLE IF NOT EXISTS `transactions` (
  `TransactionID` int NOT NULL AUTO_INCREMENT,
  `TransactionNumber` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `TransactionType` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `AccountID` int NOT NULL,
  `TransactionDate` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `CurrencyID` int NOT NULL,
  `TotalAmount` decimal(15,2) NOT NULL,
  `PaidAmount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `Notes` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `UserID` int NOT NULL,
  `OriginalTransactionID` int DEFAULT NULL COMMENT 'Used for returns to link to the original invoice',
  PRIMARY KEY (`TransactionID`),
  UNIQUE KEY `TransactionNumber` (`TransactionNumber`),
  KEY `AccountID` (`AccountID`),
  KEY `CurrencyID` (`CurrencyID`),
  KEY `UserID` (`UserID`),
  KEY `OriginalTransactionID` (`OriginalTransactionID`),
  KEY `idx_transactions_date` (`TransactionDate`),
  KEY `idx_transactions_account` (`AccountID`),
  KEY `idx_transactions_account_type` (`AccountID`,`TransactionType`),
  CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`AccountID`) REFERENCES `accounts` (`AccountID`),
  CONSTRAINT `transactions_ibfk_2` FOREIGN KEY (`CurrencyID`) REFERENCES `currencies` (`CurrencyID`),
  CONSTRAINT `transactions_ibfk_3` FOREIGN KEY (`UserID`) REFERENCES `users` (`UserID`),
  CONSTRAINT `transactions_ibfk_4` FOREIGN KEY (`OriginalTransactionID`) REFERENCES `transactions` (`TransactionID`) ON DELETE SET NULL,
  CONSTRAINT `chk_transactions_totals` CHECK (((`TotalAmount` >= 0) and (`PaidAmount` >= 0)))
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau1.transactions: ~2 rows (approximately)
INSERT INTO `transactions` (`TransactionID`, `TransactionNumber`, `TransactionType`, `AccountID`, `TransactionDate`, `CurrencyID`, `TotalAmount`, `PaidAmount`, `Notes`, `UserID`, `OriginalTransactionID`) VALUES
	(9, 'INV-2025-009', 'Sale', 2, '2025-08-29 14:58:00', 1, 100000.00, 100000.00, NULL, 3, NULL),
	(10, 'INV-2025-010', 'Sale', 11, '2025-08-29 20:24:00', 1, 550000.00, 10000.00, NULL, 6, NULL);

-- Dumping structure for table xau1.usergroups
CREATE TABLE IF NOT EXISTS `usergroups` (
  `GroupID` int NOT NULL AUTO_INCREMENT,
  `GroupName` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`GroupID`),
  UNIQUE KEY `GroupName` (`GroupName`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau1.usergroups: ~3 rows (approximately)
INSERT INTO `usergroups` (`GroupID`, `GroupName`) VALUES
	(2, 'البائعين'),
	(4, 'الحسابات'),
	(3, 'المحاسبين'),
	(1, 'المدراء');

-- Dumping structure for table xau1.users
CREATE TABLE IF NOT EXISTS `users` (
  `UserID` int NOT NULL AUTO_INCREMENT,
  `FullName` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `Username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `PasswordHash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `GroupID` int NOT NULL,
  `IsActive` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`UserID`),
  UNIQUE KEY `Username` (`Username`),
  KEY `GroupID` (`GroupID`),
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`GroupID`) REFERENCES `usergroups` (`GroupID`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table xau1.users: ~5 rows (approximately)
INSERT INTO `users` (`UserID`, `FullName`, `Username`, `PasswordHash`, `GroupID`, `IsActive`) VALUES
	(1, 'مدير النظام', 'admin', '$2y$12$P9TzJfzVjvENpxJuNcBxLuqNE/aTHXytci1x8AT5xJcyVPFfs3QXi', 1, 1),
	(2, 'موظف مبيعات', 'seller', '123', 2, 1),
	(3, 'بليغ تاج الدين', 'Balygh', '$2y$12$rGLexpVh.lYAVo0m7nXlv.vH1oK9s4ESKpaWAYghDKoiOegWG4V3K', 1, 1),
	(5, 'تاج الدين', 'تاج الدين', '$2y$12$127srPmBNqg9d5nVhhw81eepnodVb6ezEJ90ARkFICoxijhokfVUa', 3, 1),
	(6, 'خليل', 'خليل', '$2y$12$z8r9JA48MEsc/mwRh9RYVefhIgQke2fAp4.NKJrvWPg6IomXaul4O', 4, 1);

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
