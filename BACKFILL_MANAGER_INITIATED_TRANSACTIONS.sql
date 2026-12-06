-- =====================================================
-- BACKFILL MANAGER-INITIATED TRANSACTIONS
-- =====================================================
-- Purpose: Update existing transactions to properly reflect 
--          which manager initiated them
-- Date: 2026-12-06
-- =====================================================

-- =====================================================
-- STEP 1: PREVIEW RECORDS THAT WILL BE UPDATED
-- =====================================================

SELECT 
    t.id,
    t.transaction_id,
    t.receipt_id,
    t.employee_id,
    t.initiated_by_user_id,
    t.recorded_by,
    u.name as manager_name,
    u.can_initiate_transactions,
    t.transaction_type,
    t.amount,
    t.customer_name,
    DATE_FORMAT(t.created_at, '%Y-%m-%d %H:%i') as created_at
FROM transactions t
LEFT JOIN users u ON t.recorded_by = u.id
WHERE t.employee_id IS NULL 
  AND t.initiated_by_user_id IS NULL
  AND u.can_initiate_transactions = 1
ORDER BY t.created_at DESC;

-- =====================================================
-- STEP 2: COUNT RECORDS TO BE UPDATED
-- =====================================================

SELECT 
    u.name as manager_name,
    COUNT(*) as transaction_count,
    SUM(t.amount) as total_amount
FROM transactions t
LEFT JOIN users u ON t.recorded_by = u.id
WHERE t.employee_id IS NULL 
  AND t.initiated_by_user_id IS NULL
  AND u.can_initiate_transactions = 1
GROUP BY u.id, u.name
ORDER BY transaction_count DESC;

-- =====================================================
-- STEP 3: PERFORM THE UPDATE
-- =====================================================
-- This updates all transactions where:
-- 1. employee_id is NULL (no employee selected)
-- 2. initiated_by_user_id is NULL (new column not set yet)
-- 3. recorded_by is a user with can_initiate_transactions = 1 (is a manager)
--
-- Logic: If a manager recorded a transaction with no employee,
--        they likely initiated it themselves
-- =====================================================

UPDATE transactions t
INNER JOIN users u ON t.recorded_by = u.id
SET t.initiated_by_user_id = t.recorded_by
WHERE t.employee_id IS NULL 
  AND t.initiated_by_user_id IS NULL
  AND u.can_initiate_transactions = 1;

-- Expected result: "Query OK, X rows affected"

-- =====================================================
-- STEP 4: VERIFY THE UPDATE
-- =====================================================

-- Check updated records
SELECT 
    t.id,
    t.transaction_id,
    t.employee_id,
    t.initiated_by_user_id,
    t.recorded_by,
    u.name as manager_name,
    t.transaction_type,
    t.amount,
    DATE_FORMAT(t.created_at, '%Y-%m-%d %H:%i') as created_at
FROM transactions t
LEFT JOIN users u ON t.initiated_by_user_id = u.id
WHERE t.initiated_by_user_id IS NOT NULL
ORDER BY t.created_at DESC
LIMIT 50;

-- Count by manager
SELECT 
    u.name as manager_name,
    COUNT(*) as transactions_initiated,
    SUM(t.amount) as total_amount
FROM transactions t
INNER JOIN users u ON t.initiated_by_user_id = u.id
GROUP BY u.id, u.name
ORDER BY transactions_initiated DESC;

-- =====================================================
-- STEP 5: SUMMARY STATISTICS
-- =====================================================

SELECT 
    CASE 
        WHEN employee_id IS NOT NULL THEN 'Employee Initiated'
        WHEN initiated_by_user_id IS NOT NULL THEN 'Manager Initiated'
        ELSE 'Walkin/No Initiation'
    END as initiation_type,
    transaction_type,
    COUNT(*) as count,
    SUM(amount) as total_amount
FROM transactions
GROUP BY initiation_type, transaction_type
ORDER BY transaction_type, initiation_type;

-- =====================================================
-- OPTIONAL: UPDATE SPECIFIC USER ONLY
-- =====================================================
-- Use this if you only want to update transactions for a specific manager
-- Example: Namulema Racheal (user_id = 5)
-- =====================================================

-- Preview for specific user
SELECT 
    id,
    transaction_id,
    receipt_id,
    employee_id,
    initiated_by_user_id,
    recorded_by,
    transaction_type,
    amount,
    customer_name,
    DATE_FORMAT(created_at, '%Y-%m-%d %H:%i') as created_at
FROM transactions 
WHERE recorded_by = 5 
  AND employee_id IS NULL
  AND initiated_by_user_id IS NULL
ORDER BY created_at DESC;

-- Update for specific user (UNCOMMENT TO RUN)
-- UPDATE transactions 
-- SET initiated_by_user_id = 5
-- WHERE recorded_by = 5 
--   AND employee_id IS NULL
--   AND initiated_by_user_id IS NULL;

-- =====================================================
-- SPECIAL CASE: TRANSACTIONS WITH EMPLOYEES
-- =====================================================
-- These should NOT be updated because an employee was selected
-- Just for verification - these should have employee_id populated
-- =====================================================

SELECT 
    t.id,
    t.employee_id,
    CONCAT(e.first_name, ' ', e.last_name) as employee_name,
    t.initiated_by_user_id,
    t.recorded_by,
    u.name as recorded_by_name,
    t.transaction_type,
    t.amount
FROM transactions t
LEFT JOIN employees e ON t.employee_id = e.employee_id
LEFT JOIN users u ON t.recorded_by = u.id
WHERE t.employee_id IS NOT NULL
ORDER BY t.created_at DESC
LIMIT 20;

-- =====================================================
-- NOTES
-- =====================================================
-- 1. This backfill assumes managers who recorded transactions with no 
--    employee selected were initiating them on their own behalf
--
-- 2. The frontend will now display:
--    - "Manager Name (Manager)" for initiated_by_user_id records
--    - "Employee Name" for employee_id records
--    - "Walkin Client" or "-" for neither
--
-- 3. The recorded_by field remains unchanged and always shows who 
--    actually created the record in the system
--
-- 4. To undo this update (if needed):
--    UPDATE transactions SET initiated_by_user_id = NULL 
--    WHERE initiated_by_user_id IS NOT NULL;
-- =====================================================
