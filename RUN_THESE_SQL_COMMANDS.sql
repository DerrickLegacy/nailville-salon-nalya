-- =====================================================
-- QUICK SQL COMMANDS TO RUN IN phpMyAdmin
-- =====================================================
-- Copy and paste these commands in order
-- Date: 2026-12-06
-- =====================================================

-- =====================================================
-- COMMAND 1: Add initiated_by_user_id column
-- =====================================================

ALTER TABLE `transactions` 
ADD COLUMN `initiated_by_user_id` BIGINT UNSIGNED NULL AFTER `employee_id`;

ALTER TABLE `transactions`
ADD CONSTRAINT `transactions_initiated_by_user_id_foreign` 
FOREIGN KEY (`initiated_by_user_id`) 
REFERENCES `users`(`id`) 
ON DELETE SET NULL;

-- =====================================================
-- COMMAND 2: Backfill existing manager records
-- =====================================================

UPDATE transactions t
INNER JOIN users u ON t.recorded_by = u.id
SET t.initiated_by_user_id = t.recorded_by
WHERE t.employee_id IS NULL 
  AND t.initiated_by_user_id IS NULL
  AND u.can_initiate_transactions = 1;

-- =====================================================
-- COMMAND 3: Change date column to DATETIME
-- =====================================================

ALTER TABLE `transactions` 
MODIFY COLUMN `date` DATETIME NULL;

-- =====================================================
-- COMMAND 4: Update existing dates to include time
-- =====================================================

-- Copy time from created_at to date for existing records
UPDATE transactions 
SET date = created_at
WHERE TIME(date) = '00:00:00' 
  AND created_at IS NOT NULL;

-- =====================================================
-- COMMAND 5: Verify everything worked
-- =====================================================

-- Check columns exist and have correct types
SELECT 
    COLUMN_NAME, 
    COLUMN_TYPE,
    IS_NULLABLE
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_NAME = 'transactions' 
AND COLUMN_NAME IN ('initiated_by_user_id', 'date', 'created_at')
ORDER BY ORDINAL_POSITION;

-- Check data looks correct
SELECT 
    t.id,
    t.employee_id,
    t.initiated_by_user_id,
    u.name as manager_name,
    DATE_FORMAT(t.date, '%Y-%m-%d %H:%i') as date_with_time,
    t.transaction_type,
    t.amount
FROM transactions t
LEFT JOIN users u ON t.initiated_by_user_id = u.id
ORDER BY t.id DESC 
LIMIT 20;

-- Count transactions by initiation type
SELECT 
    CASE 
        WHEN employee_id IS NOT NULL THEN 'Employee Initiated'
        WHEN initiated_by_user_id IS NOT NULL THEN 'Manager Initiated'
        ELSE 'Walkin/No Initiation'
    END as initiation_type,
    COUNT(*) as count,
    SUM(amount) as total_amount
FROM transactions
GROUP BY initiation_type;

-- =====================================================
-- ALL DONE! 
-- =====================================================
-- Expected results:
-- 1. initiated_by_user_id column exists (BIGINT UNSIGNED NULL)
-- 2. date column is now DATETIME (not DATE)
-- 3. Manager-initiated transactions show manager name
-- 4. All transactions preserved with no data loss
-- =====================================================
