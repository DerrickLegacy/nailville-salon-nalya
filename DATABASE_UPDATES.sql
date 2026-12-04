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

-- ============================================================
-- 4. INVESTIGATION: NULL service_description TRANSACTIONS
-- ============================================================
-- Date: December 4, 2026
-- Issue: Transactions showing as "Unknown Section" in reports
-- Root Cause: Old transactions have service_description = NULL
-- ============================================================

-- Count NULL service transactions by type
SELECT 
    'NULL Service Transactions' as issue,
    transaction_type,
    COUNT(*) as transaction_count,
    SUM(amount) as total_amount
FROM transactions
WHERE service_description IS NULL
GROUP BY transaction_type
ORDER BY transaction_type;

-- View recent NULL service transactions (Income)
SELECT 
    id,
    receipt_id,
    date,
    transaction_type,
    amount,
    customer_name,
    service_description,
    notes,
    created_at
FROM transactions
WHERE service_description IS NULL
AND transaction_type = 'Income'
ORDER BY created_at DESC
LIMIT 20;

-- Summary of all transaction issues
SELECT 
    CASE 
        WHEN t.service_description IS NULL THEN 'NULL (no service recorded)'
        WHEN s.id IS NULL AND t.service_description REGEXP '^[0-9]+$' THEN 'Deleted Service'
        WHEN s.id IS NULL THEN 'Legacy Text'
        WHEN s.section_id IS NULL THEN 'No section assigned'
        WHEN sec.id IS NULL THEN 'Invalid section_id'
        ELSE 'Valid'
    END as issue_type,
    COUNT(*) as transaction_count,
    SUM(t.amount) as total_amount
FROM transactions t
LEFT JOIN services s ON t.service_description = s.id
LEFT JOIN sections sec ON s.section_id = sec.id
WHERE t.transaction_type = 'Income'
GROUP BY issue_type
ORDER BY total_amount DESC;

-- ============================================================
-- SOLUTION IMPLEMENTED (Code Fix - No SQL Changes Needed)
-- ============================================================
-- File: app/Http/Controllers/ReportController.php
-- 
-- The ReportController has been updated to handle NULL service_description:
-- - NULL transactions now appear under "Unclassified" section
-- - Service name shows as "No Service Recorded"
-- - No database changes required
-- 
-- See UNKNOWN_SECTION_ISSUE_RESOLVED.md for complete details
-- See INVESTIGATE_UNKNOWN_SECTION.sql for more diagnostic queries
-- ============================================================

-- ============================================================
-- OPTIONAL FIX: Assign NULL transactions to default service
-- ============================================================
-- Only run this if you want to assign these to a specific service

-- Step 1: Create a default "Unknown Service" (OPTIONAL)
-- INSERT INTO services (service_code, name, section_id, trans_type, price, status)
-- VALUES ('UNKNOWN', 'Unknown/Not Recorded', 4, 'income', 0.00, 'Active');

-- Step 2: Get the new service ID
-- SELECT id FROM services WHERE service_code = 'UNKNOWN';

-- Step 3: Update NULL transactions (replace 999 with actual service ID)
-- UPDATE transactions 
-- SET service_description = 999
-- WHERE service_description IS NULL 
-- AND transaction_type = 'Income';

-- ============================================================
-- NOTES
-- ============================================================
-- 1. NULL service_description transactions are legacy data
-- 2. These likely came from early system usage or data imports
-- 3. Code fix is preferred over database updates to preserve data integrity
-- 4. Transactions continue to work normally, just grouped differently in reports
-- ============================================================

-- ============================================================
-- 5. FIX NULL service_description TRANSACTIONS
-- ============================================================
-- Date: December 4, 2026
-- Issue: Transactions created with "Other" service have NULL service_description
-- Solution: Update to use Service ID 12 ("Other")
-- ============================================================

-- Preview what will be updated
SELECT 
    'Transactions to be updated' as label,
    transaction_type,
    COUNT(*) as count,
    SUM(amount) as total_amount
FROM transactions
WHERE service_description IS NULL
GROUP BY transaction_type;

-- FIX: Update NULL service_description to Service ID 12
UPDATE transactions
SET service_description = '12'
WHERE service_description IS NULL
AND transaction_type = 'Income';

UPDATE transactions
SET service_description = '12'
WHERE service_description IS NULL
AND transaction_type = 'Expense';

-- Verification: Check no NULL remain
SELECT 
    'Remaining NULL after fix' as label,
    COUNT(*) as count
FROM transactions
WHERE service_description IS NULL;
-- Should return 0

-- Verification: Check "Others" section total
SELECT 
    'Others Section Total' as label,
    COUNT(*) as transaction_count,
    SUM(amount) as total_amount
FROM transactions t
INNER JOIN services s ON t.service_description = s.id
INNER JOIN sections sec ON s.section_id = sec.id
WHERE sec.name = 'Others'
AND transaction_type = 'Income'
AND YEAR(date) = 2026;

-- ============================================================
-- CODE CHANGES MADE (for reference)
-- ============================================================
-- File: app/Http/Controllers/TransactionController.php
-- 
-- store() method now sets:
--   'service_description' => $firstServiceId
--   (instead of NULL)
--
-- update() method now sets:
--   'service_description' => first service from service_ids array
--   (with fallback to old logic)
--
-- This ensures:
-- - Dashboard shows "Other" instead of "-"
-- - Reports group under "Others" section instead of "Unclassified"
-- - No future NULL service_description transactions
-- ============================================================
