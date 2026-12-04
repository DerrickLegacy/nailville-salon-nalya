-- ============================================================
-- INVESTIGATION: 970,000 UGX in "Unknown Section" Issue
-- ============================================================
-- ROOT CAUSE FOUND: Transactions with service_description = NULL
-- These transactions were created without recording which service was provided
-- ============================================================

-- STEP 1: Count and sum all transactions with NULL service_description
SELECT 
    'NULL Service Transactions' as label,
    transaction_type,
    COUNT(*) as transaction_count,
    SUM(amount) as total_amount
FROM transactions
WHERE service_description IS NULL
GROUP BY transaction_type
ORDER BY transaction_type;

-- STEP 2: Show recent transactions with NULL service_description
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
ORDER BY created_at DESC
LIMIT 50;

-- STEP 3: Check all services and their section relationships
-- This shows which services have missing or invalid section_id
SELECT 
    s.id,
    s.name,
    s.service_code,
    s.section_id,
    sec.name as section_name,
    s.trans_type,
    CASE 
        WHEN s.section_id IS NULL THEN 'NO SECTION_ID'
        WHEN sec.id IS NULL THEN 'INVALID SECTION_ID'
        ELSE 'OK'
    END as status
FROM services s
LEFT JOIN sections sec ON s.section_id = sec.id
ORDER BY status DESC, s.id;

-- STEP 4: Find transactions using services with missing sections
-- This shows which transactions are affected
SELECT 
    t.id as transaction_id,
    t.date,
    t.amount,
    t.service_description,
    s.id as service_id,
    s.name as service_name,
    s.section_id,
    sec.name as section_name
FROM transactions t
LEFT JOIN services s ON t.service_description = s.id
LEFT JOIN sections sec ON s.section_id = sec.id
WHERE t.transaction_type = 'Income'
AND t.service_description IS NOT NULL
AND (s.section_id IS NULL OR sec.id IS NULL)
ORDER BY t.date DESC
LIMIT 50;

-- STEP 5: Calculate total amount for transactions with invalid/missing services
SELECT 
    'Invalid Service Transactions' as label,
    COUNT(*) as transaction_count,
    SUM(t.amount) as total_amount
FROM transactions t
LEFT JOIN services s ON t.service_description = s.id
LEFT JOIN sections sec ON s.section_id = sec.id
WHERE t.transaction_type = 'Income'
AND t.service_description IS NOT NULL
AND (s.id IS NULL OR s.section_id IS NULL OR sec.id IS NULL);

-- STEP 6: Group by service to see breakdown
SELECT 
    t.service_description,
    s.name as service_name,
    s.section_id,
    COUNT(*) as transaction_count,
    SUM(t.amount) as total_amount
FROM transactions t
LEFT JOIN services s ON t.service_description = s.id
LEFT JOIN sections sec ON s.section_id = sec.id
WHERE t.transaction_type = 'Income'
AND t.service_description IS NOT NULL
AND (s.id IS NULL OR s.section_id IS NULL OR sec.id IS NULL)
GROUP BY t.service_description, s.name, s.section_id
ORDER BY total_amount DESC;

-- STEP 7: Check if there are transactions with service_description 
-- that don't match any service ID at all
SELECT 
    t.service_description,
    COUNT(*) as count,
    SUM(t.amount) as total_amount
FROM transactions t
LEFT JOIN services s ON t.service_description = s.id
WHERE t.transaction_type = 'Income'
AND t.service_description IS NOT NULL
AND s.id IS NULL
GROUP BY t.service_description
ORDER BY total_amount DESC;

-- STEP 8: Check the new transaction_services table
-- (transactions created after multi-service feature)
SELECT 
    t.id as transaction_id,
    t.amount as transaction_amount,
    GROUP_CONCAT(s.name) as services_used,
    GROUP_CONCAT(s.section_id) as section_ids,
    GROUP_CONCAT(sec.name) as section_names
FROM transactions t
INNER JOIN transaction_services ts ON t.id = ts.transaction_id
INNER JOIN services s ON ts.service_id = s.id
LEFT JOIN sections sec ON s.section_id = sec.id
WHERE t.transaction_type = 'Income'
GROUP BY t.id, t.amount
HAVING GROUP_CONCAT(sec.name) IS NULL OR GROUP_CONCAT(sec.name) LIKE '%NULL%'
LIMIT 20;

-- ============================================================
-- DIAGNOSTIC QUERY - Use this to identify all problem transactions
-- ============================================================
SELECT 
    t.id,
    t.receipt_id,
    t.service_description,
    t.amount,
    t.transaction_type,
    t.date,
    t.created_at,
    CASE 
        WHEN t.service_description IS NULL THEN 'NULL (no service recorded)'
        WHEN s.id IS NULL AND t.service_description REGEXP '^[0-9]+$' THEN 'Deleted Service (ID exists but service deleted)'
        WHEN s.id IS NULL THEN 'Legacy Text (not a valid ID)'
        WHEN s.section_id IS NULL THEN 'Service exists but no section assigned'
        WHEN sec.id IS NULL THEN 'Service has invalid section_id'
        ELSE 'Valid Service'
    END as issue_type
FROM transactions t
LEFT JOIN services s ON t.service_description = s.id
LEFT JOIN sections sec ON s.section_id = sec.id
WHERE (
    t.service_description IS NULL
    OR s.id IS NULL
    OR s.section_id IS NULL
    OR sec.id IS NULL
)
AND t.transaction_type = 'Income'
ORDER BY t.created_at DESC
LIMIT 100;

-- ============================================================
-- SUMMARY - Total amount by issue type
-- ============================================================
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
-- FIX QUERIES (OPTIONAL - run after reviewing results)
-- ============================================================

-- FIX 1: If services are missing section_id, assign them to "Others" (section_id = 4)
-- UNCOMMENT AFTER REVIEWING RESULTS:
-- UPDATE services 
-- SET section_id = 4 
-- WHERE section_id IS NULL 
-- AND trans_type = 'income';

-- FIX 2: If services have invalid section_id, assign them to "Others" (section_id = 4)
-- UNCOMMENT AFTER REVIEWING RESULTS:
-- UPDATE services s
-- LEFT JOIN sections sec ON s.section_id = sec.id
-- SET s.section_id = 4
-- WHERE sec.id IS NULL
-- AND s.trans_type = 'income';

-- ============================================================
-- NOTE ABOUT NULL SERVICE_DESCRIPTION TRANSACTIONS
-- ============================================================
-- Transactions with NULL service_description cannot be fixed automatically
-- because we don't know which service was actually provided.
-- 
-- Options:
-- 1. Leave them as "Unclassified" in reports (already handled in code)
-- 2. Manually review and update each transaction with correct service_description
-- 3. Create a default "Unknown Service" entry and assign these to it
--
-- The ReportController has been updated to show these as:
-- Section: "Unclassified"
-- Service: "No Service Recorded"
-- ============================================================

-- ============================================================
-- VERIFICATION AFTER FIX
-- ============================================================

-- Verify all income services have valid sections
-- SELECT 
--     COUNT(*) as services_without_valid_section
-- FROM services s
-- LEFT JOIN sections sec ON s.section_id = sec.id
-- WHERE s.trans_type = 'income'
-- AND (s.section_id IS NULL OR sec.id IS NULL);
-- Should return 0 after fix

