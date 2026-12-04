-- ============================================================
-- FIX NULL service_description IN TRANSACTIONS
-- ============================================================
-- This script updates transactions with NULL service_description
-- to use service ID 12 ("Other") so they appear in reports properly
-- ============================================================

-- STEP 1: BACKUP - View what will be changed
SELECT 
    id,
    receipt_id,
    date,
    amount,
    transaction_type,
    service_description,
    notes,
    created_at
FROM transactions
WHERE service_description IS NULL
ORDER BY created_at DESC;

-- Count of transactions to be updated
SELECT 
    'Transactions with NULL service_description' as label,
    transaction_type,
    COUNT(*) as count,
    SUM(amount) as total_amount
FROM transactions
WHERE service_description IS NULL
GROUP BY transaction_type;

-- ============================================================
-- STEP 2: UPDATE NULL TRANSACTIONS TO SERVICE ID 12 (OTHER)
-- ============================================================

-- Update all NULL service_description to use Service ID 12 ("Other")
UPDATE transactions
SET service_description = '12'
WHERE service_description IS NULL
AND transaction_type = 'Income';

-- Verify the update for Income transactions
SELECT 
    'After Update - Service 12 (Other)' as label,
    COUNT(*) as transaction_count,
    SUM(amount) as total_amount
FROM transactions
WHERE service_description = '12'
AND transaction_type = 'Income';

-- Update NULL expense transactions as well (if any)
UPDATE transactions
SET service_description = '12'
WHERE service_description IS NULL
AND transaction_type = 'Expense';

-- ============================================================
-- STEP 3: VERIFY - Check that no NULL service_description remain
-- ============================================================

SELECT 
    'Remaining NULL service_description' as label,
    transaction_type,
    COUNT(*) as count,
    SUM(amount) as total_amount
FROM transactions
WHERE service_description IS NULL
GROUP BY transaction_type;
-- Should return 0 rows

-- ============================================================
-- STEP 4: ALTERNATIVE - Sync with transaction_services table
-- ============================================================
-- If you want to populate service_description from the transaction_services
-- pivot table (for transactions created after multi-service feature)

UPDATE transactions t
INNER JOIN (
    SELECT 
        ts.transaction_id,
        MIN(ts.service_id) as first_service_id
    FROM transaction_services ts
    GROUP BY ts.transaction_id
) first_service ON t.id = first_service.transaction_id
SET t.service_description = first_service.first_service_id
WHERE t.service_description IS NULL;

-- ============================================================
-- STEP 5: FINAL VERIFICATION
-- ============================================================

-- Check the distribution of service_description values
SELECT 
    t.service_description,
    s.name as service_name,
    sec.name as section_name,
    COUNT(*) as transaction_count,
    SUM(t.amount) as total_amount
FROM transactions t
LEFT JOIN services s ON t.service_description = s.id
LEFT JOIN sections sec ON s.section_id = sec.id
WHERE t.transaction_type = 'Income'
AND YEAR(t.date) = 2026
GROUP BY t.service_description, s.name, sec.name
ORDER BY total_amount DESC;

-- Check that "Unclassified" section is now gone or minimal
SELECT 
    CASE 
        WHEN t.service_description IS NULL THEN 'NULL (Unclassified)'
        WHEN s.id IS NULL THEN 'Service Deleted'
        WHEN sec.name = 'Others' THEN 'Others Section'
        ELSE sec.name
    END as section_name,
    COUNT(*) as transaction_count,
    SUM(t.amount) as total_amount
FROM transactions t
LEFT JOIN services s ON t.service_description = s.id
LEFT JOIN sections sec ON s.section_id = sec.id
WHERE t.transaction_type = 'Income'
AND YEAR(t.date) = 2026
GROUP BY section_name
ORDER BY total_amount DESC;

-- ============================================================
-- ROLLBACK (if needed)
-- ============================================================
-- If you need to undo the update (not recommended):
-- UPDATE transactions 
-- SET service_description = NULL 
-- WHERE service_description = '12' 
-- AND created_at < '2026-12-04 00:00:00';

-- ============================================================
-- NOTES
-- ============================================================
-- 1. Service ID 12 is "Other" with section_id = 4 (Others)
-- 2. After this update, all transactions will have a valid service
-- 3. Reports will now group these under "Others" section instead of "Unclassified"
-- 4. The code fix ensures future transactions always have service_description set
-- 5. Run STEP 1 first to see what will be changed before running STEP 2
-- ============================================================
