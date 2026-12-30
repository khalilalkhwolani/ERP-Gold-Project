-- Empty CI schema derived from DB/DataBase.sql. No business data.
-- Migrations create sessions and add inventory_items.PurityID after this snapshot.
SET FOREIGN_KEY_CHECKS=0;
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `action` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `model` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `meta` json DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `categories` (
  `CategoryID` int NOT NULL AUTO_INCREMENT,
  `CategoryName` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `CategoryType` enum('Purity','ProductType') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `BuyPricePerGram` decimal(10,2) DEFAULT NULL,
  `SellPricePerGram` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`CategoryID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `currencies` (
  `CurrencyID` int NOT NULL AUTO_INCREMENT,
  `CurrencyCode` varchar(5) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `CurrencyName` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `IsDefault` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`CurrencyID`),
  UNIQUE KEY `CurrencyCode` (`CurrencyCode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE IF NOT EXISTS `grouppermissions` (
  `GroupID` int NOT NULL,
  `PermissionID` int NOT NULL,
  PRIMARY KEY (`GroupID`,`PermissionID`),
  KEY `PermissionID` (`PermissionID`),
  CONSTRAINT `grouppermissions_ibfk_1` FOREIGN KEY (`GroupID`) REFERENCES `usergroups` (`GroupID`) ON DELETE CASCADE,
  CONSTRAINT `grouppermissions_ibfk_2` FOREIGN KEY (`PermissionID`) REFERENCES `permissions` (`PermissionID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inventory_items` (
  `ItemID` int NOT NULL AUTO_INCREMENT,
  `ItemCode` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ProductID` int NOT NULL,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `permissions` (
  `PermissionID` int NOT NULL AUTO_INCREMENT,
  `PermissionName` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `Description` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`PermissionID`),
  UNIQUE KEY `PermissionName` (`PermissionName`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `system_settings` (
  `key` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `usergroups` (
  `GroupID` int NOT NULL AUTO_INCREMENT,
  `GroupName` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`GroupID`),
  UNIQUE KEY `GroupName` (`GroupName`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE IF NOT EXISTS `warehouses` (
  `WarehouseID` int NOT NULL AUTO_INCREMENT,
  `WarehouseName` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `IsDefault` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`WarehouseID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET FOREIGN_KEY_CHECKS=1;
