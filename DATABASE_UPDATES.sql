-- ============================================================
-- DATABASE UPDATES FOR NAILVILLE SALON
-- Date: December 3, 2026
-- Run these in phpMyAdmin SQL tab
-- ============================================================

-- ============================================================
-- 1. ADD can_initiate_transactions COLUMN TO users TABLE
-- ============================================================
ALTER TABLE `users` 
ADD COLUMN `can_initiate_transactions` TINYINT(1) NOT NULL DEFAULT 0 
COMMENT 'Whether user can be selected in transaction forms' 
AFTER `activity`;

-- Update existing admin users to have this permission
UPDATE `users` 
SET `can_initiate_transactions` = 1 
WHERE `role` = 'admin';

-- ============================================================
-- 2. CREATE activity_logs TABLE
-- ============================================================
CREATE TABLE `activity_logs` (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT(20) UNSIGNED DEFAULT NULL COMMENT 'User who performed the action',
  `action` VARCHAR(50) NOT NULL COMMENT 'create, update, delete, login, logout',
  `model_type` VARCHAR(100) DEFAULT NULL COMMENT 'Model class name (e.g., App\\Models\\Transaction)',
  `model_id` BIGINT(20) UNSIGNED DEFAULT NULL COMMENT 'ID of the affected model',
  `old_values` JSON DEFAULT NULL COMMENT 'Data before change',
  `new_values` JSON DEFAULT NULL COMMENT 'Data after change',
  `ip_address` VARCHAR(45) DEFAULT NULL COMMENT 'User IP address',
  `user_agent` TEXT DEFAULT NULL COMMENT 'Browser user agent',
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `activity_logs_user_id_index` (`user_id`),
  KEY `activity_logs_model_index` (`model_type`, `model_id`),
  KEY `activity_logs_action_index` (`action`),
  KEY `activity_logs_created_at_index` (`created_at`),
  CONSTRAINT `activity_logs_user_id_foreign` 
    FOREIGN KEY (`user_id`) 
    REFERENCES `users` (`id`) 
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 3. CREATE transaction_services TABLE (Multi-Service Support)
-- ============================================================
CREATE TABLE `transaction_services` (
  `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `transaction_id` BIGINT(20) UNSIGNED NOT NULL COMMENT 'Reference to transactions table',
  `service_id` INT(10) UNSIGNED NOT NULL COMMENT 'Reference to services table',
  `quantity` INT(11) NOT NULL DEFAULT 1 COMMENT 'Number of times service provided',
  `price_at_time` DECIMAL(12,2) NOT NULL COMMENT 'Price when transaction created (for history)',
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `transaction_services_transaction_id_foreign` (`transaction_id`),
  KEY `transaction_services_service_id_foreign` (`service_id`),
  KEY `transaction_services_created_at_index` (`created_at`),
  CONSTRAINT `transaction_services_transaction_id_foreign` 
    FOREIGN KEY (`transaction_id`) 
    REFERENCES `transactions` (`id`) 
    ON DELETE CASCADE,
  CONSTRAINT `transaction_services_service_id_foreign` 
    FOREIGN KEY (`service_id`) 
    REFERENCES `services` (`id`) 
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- VERIFICATION QUERIES (Run these to verify tables were created)
-- ============================================================

-- Check if can_initiate_transactions column exists
SHOW COLUMNS FROM `users` LIKE 'can_initiate_transactions';

-- Check if activity_logs table exists and structure
DESCRIBE `activity_logs`;

-- Check if transaction_services table exists and structure
DESCRIBE `transaction_services`;

-- Count records in new tables (should be 0 initially)
SELECT 'activity_logs' as table_name, COUNT(*) as record_count FROM `activity_logs`
UNION ALL
SELECT 'transaction_services' as table_name, COUNT(*) as record_count FROM `transaction_services`;

-- ============================================================
-- OPTIONAL: Sample data for testing (DO NOT RUN ON PRODUCTION)
-- ============================================================

-- To test activity logs, perform any action in the app (login, create transaction, etc.)

-- To test transaction_services with existing transaction (EXAMPLE - adjust IDs):
-- INSERT INTO `transaction_services` (`transaction_id`, `service_id`, `quantity`, `price_at_time`)
-- VALUES (1, 3, 1, 15000.00), (1, 7, 1, 25000.00);

-- ============================================================
-- ROLLBACK QUERIES (Only if you need to undo changes)
-- ============================================================

-- WARNING: These will delete data! Use with caution!

-- Drop transaction_services table
-- DROP TABLE IF EXISTS `transaction_services`;

-- Drop activity_logs table
-- DROP TABLE IF EXISTS `activity_logs`;

-- Remove can_initiate_transactions column
-- ALTER TABLE `users` DROP COLUMN `can_initiate_transactions`;

-- ============================================================
-- END OF DATABASE UPDATES
-- ============================================================
