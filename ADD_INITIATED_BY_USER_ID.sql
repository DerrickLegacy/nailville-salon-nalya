-- =====================================================
-- ADD initiated_by_user_id COLUMN TO TRANSACTIONS TABLE
-- =====================================================
-- This column stores which manager/system user initiated 
-- the transaction on behalf of someone
-- Date: 2026-12-06
-- =====================================================

-- Add the new column
ALTER TABLE `transactions` 
ADD COLUMN `initiated_by_user_id` BIGINT UNSIGNED NULL AFTER `employee_id`;

-- Add foreign key constraint
ALTER TABLE `transactions`
ADD CONSTRAINT `transactions_initiated_by_user_id_foreign` 
FOREIGN KEY (`initiated_by_user_id`) 
REFERENCES `users`(`id`) 
ON DELETE SET NULL;

-- Verify the column was added
SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_KEY
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_NAME = 'transactions' 
AND COLUMN_NAME = 'initiated_by_user_id';

-- =====================================================
-- EXPLANATION OF COLUMNS
-- =====================================================
-- employee_id: When an EMPLOYEE initiates the transaction (from employees table)
-- initiated_by_user_id: When a MANAGER initiates the transaction (from users table)
-- recorded_by: The logged-in user who actually created this transaction record
--
-- Example scenarios:
-- 1. Employee John does service for client:
--    employee_id = John's ID, initiated_by_user_id = NULL, recorded_by = receptionist's user ID
--
-- 2. Manager Rachel initiates expense:
--    employee_id = NULL, initiated_by_user_id = Rachel's user ID, recorded_by = current logged-in user ID
--
-- =====================================================
-- DATA MIGRATION: BACKFILL EXISTING RECORDS
-- =====================================================
-- For transactions where employee_id is NULL and recorded_by is a manager,
-- we assume the manager initiated the transaction themselves
-- =====================================================

-- First, check which records will be affected
SELECT 
    t.id,
    t.employee_id,
    t.initiated_by_user_id,
    t.recorded_by,
    u.name as recorded_by_name,
    u.can_initiate_transactions,
    t.transaction_type,
    t.amount,
    t.created_at
FROM transactions t
LEFT JOIN users u ON t.recorded_by = u.id
WHERE t.employee_id IS NULL 
  AND t.initiated_by_user_id IS NULL
  AND u.can_initiate_transactions = 1
ORDER BY t.created_at DESC;

-- Count how many records will be updated
SELECT COUNT(*) as records_to_update
FROM transactions t
LEFT JOIN users u ON t.recorded_by = u.id
WHERE t.employee_id IS NULL 
  AND t.initiated_by_user_id IS NULL
  AND u.can_initiate_transactions = 1;

-- =====================================================
-- UPDATE: Backfill initiated_by_user_id for managers
-- =====================================================
-- This assumes that if a manager (user with can_initiate_transactions=1) 
-- recorded a transaction with no employee_id, they initiated it themselves
-- =====================================================

UPDATE transactions t
INNER JOIN users u ON t.recorded_by = u.id
SET t.initiated_by_user_id = t.recorded_by
WHERE t.employee_id IS NULL 
  AND t.initiated_by_user_id IS NULL
  AND u.can_initiate_transactions = 1;

-- Verify the update
SELECT 
    t.id,
    t.employee_id,
    t.initiated_by_user_id,
    t.recorded_by,
    u.name as manager_name,
    t.transaction_type,
    t.amount,
    t.created_at
FROM transactions t
LEFT JOIN users u ON t.initiated_by_user_id = u.id
WHERE t.initiated_by_user_id IS NOT NULL
ORDER BY t.created_at DESC
LIMIT 20;

-- =====================================================
-- SPECIFIC USER UPDATE (if needed)
-- =====================================================
-- If you want to update records for a specific user (e.g., user ID 5 = Namulema Racheal)
-- =====================================================

-- Check records for specific user
SELECT 
    id,
    employee_id,
    initiated_by_user_id,
    recorded_by,
    transaction_type,
    amount,
    customer_name,
    created_at
FROM transactions 
WHERE recorded_by = 5 
  AND employee_id IS NULL
ORDER BY created_at DESC;

-- Update records for specific user (Namulema Racheal, user_id = 5)
-- UPDATE transactions 
-- SET initiated_by_user_id = 5
-- WHERE recorded_by = 5 
--   AND employee_id IS NULL
--   AND initiated_by_user_id IS NULL;

-- =====================================================
-- VERIFICATION QUERIES
-- =====================================================

-- Count transactions by initiation type
SELECT 
    CASE 
        WHEN employee_id IS NOT NULL THEN 'Initiated by Employee'
        WHEN initiated_by_user_id IS NOT NULL THEN 'Initiated by Manager'
        ELSE 'Walkin/No Initiation'
    END as initiation_type,
    COUNT(*) as count,
    SUM(amount) as total_amount
FROM transactions
GROUP BY initiation_type;

-- See all manager-initiated transactions
SELECT 
    t.id,
    t.transaction_type,
    t.amount,
    u.name as manager_name,
    t.customer_name,
    t.created_at
FROM transactions t
INNER JOIN users u ON t.initiated_by_user_id = u.id
WHERE t.initiated_by_user_id IS NOT NULL
ORDER BY t.created_at DESC;

-- =====================================================
-- ROLLBACK (if needed)
-- =====================================================
-- To remove the column and all changes:
-- ALTER TABLE `transactions` DROP FOREIGN KEY `transactions_initiated_by_user_id_foreign`;
-- ALTER TABLE `transactions` DROP COLUMN `initiated_by_user_id`;
-- =====================================================
