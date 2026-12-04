-- ============================================================
-- TRACE UNKNOWN/DELETED SERVICES IN TRANSACTIONS
-- Run these queries in phpMyAdmin to investigate
-- ============================================================

-- ============================================================
-- 1. FIND ALL TRANSACTIONS WITH MISSING/DELETED SERVICES
-- ============================================================
-- This shows transactions where service_description doesn't match any service ID
SELECT 
    t.id,
    t.receipt_id,
    t.service_description,
    t.amount,
    t.transaction_type,
    t.date,
    t.created_at,
    CASE 
        WHEN s.id IS NULL AND t.service_description REGEXP '^[0-9]+$' THEN 'Deleted Service (ID exists but service deleted)'
        WHEN s.id IS NULL AND t.service_description IS NOT NULL THEN 'Legacy Text (not a valid ID)'
        WHEN t.service_description IS NULL THEN 'NULL (no service recorded)'
        ELSE 'Valid Service'
    END as issue_type
FROM transactions t
LEFT JOIN services s ON t.service_description = s.id
WHERE s.id IS NULL
ORDER BY t.created_at DESC;

-- ============================================================
-- 2. COUNT TRANSACTIONS BY ISSUE TYPE
-- ============================================================
SELECT 
    CASE 
        WHEN s.id IS NULL AND t.service_description REGEXP '^[0-9]+$' THEN 'Deleted Service'
        WHEN s.id IS NULL AND t.service_description IS NOT NULL THEN 'Legacy Text'
        WHEN t.service_description IS NULL THEN 'NULL Service'
        ELSE 'Valid Service'
    END as issue_type,
    COUNT(*) as transaction_count,
    SUM(t.amount) as total_amount,
    MIN(t.date) as earliest_date,
    MAX(t.date) as latest_date
FROM transactions t
LEFT JOIN services s ON t.service_description = s.id
GROUP BY issue_type
ORDER BY transaction_count DESC;

-- ============================================================
-- 3. FIND SPECIFIC DELETED SERVICE IDs
-- ============================================================
-- Shows which service IDs are referenced but don't exist anymore
SELECT 
    t.service_description as deleted_service_id,
    COUNT(*) as usage_count,
    SUM(t.amount) as total_amount,
    MIN(t.date) as first_used,
    MAX(t.date) as last_used,
    GROUP_CONCAT(DISTINCT t.transaction_type) as transaction_types
FROM transactions t
LEFT JOIN services s ON t.service_description = s.id
WHERE s.id IS NULL 
  AND t.service_description REGEXP '^[0-9]+$'  -- Only numeric IDs
GROUP BY t.service_description
ORDER BY usage_count DESC;

-- ============================================================
-- 4. FIND LEGACY TEXT DESCRIPTIONS
-- ============================================================
-- Shows transactions with text descriptions (not IDs)
SELECT 
    t.service_description as legacy_text,
    COUNT(*) as usage_count,
    SUM(t.amount) as total_amount,
    MIN(t.date) as first_used,
    MAX(t.date) as last_used
FROM transactions t
LEFT JOIN services s ON t.service_description = s.id
WHERE s.id IS NULL 
  AND t.service_description IS NOT NULL
  AND NOT (t.service_description REGEXP '^[0-9]+$')  -- Non-numeric
GROUP BY t.service_description
ORDER BY usage_count DESC;

-- ============================================================
-- 5. CHECK NULL SERVICE DESCRIPTIONS
-- ============================================================
SELECT 
    COUNT(*) as null_service_count,
    SUM(amount) as total_amount,
    MIN(date) as earliest,
    MAX(date) as latest
FROM transactions
WHERE service_description IS NULL;

-- ============================================================
-- 6. SAMPLE TRANSACTIONS WITH ISSUES (For detailed inspection)
-- ============================================================
SELECT 
    t.id,
    t.receipt_id,
    t.service_description,
    t.amount,
    t.transaction_type,
    t.customer_name,
    CONCAT(e.first_name, ' ', e.last_name) as employee_name,
    u.name as recorded_by_name,
    t.date,
    t.created_at,
    CASE 
        WHEN s.id IS NULL AND t.service_description REGEXP '^[0-9]+$' THEN 'Deleted Service'
        WHEN s.id IS NULL AND t.service_description IS NOT NULL THEN 'Legacy Text'
        WHEN t.service_description IS NULL THEN 'NULL'
    END as issue
FROM transactions t
LEFT JOIN services s ON t.service_description = s.id
LEFT JOIN employees e ON t.employee_id = e.employee_id
LEFT JOIN users u ON t.recorded_by = u.id
WHERE s.id IS NULL
ORDER BY t.amount DESC
LIMIT 50;

-- ============================================================
-- 7. FIND IF SERVICES TABLE HAS GAPS IN IDs
-- ============================================================
-- This helps identify which service IDs were deleted
SELECT 
    id as service_id,
    name as service_name,
    status
FROM services
ORDER BY id;

-- Compare with transactions to find missing IDs:
SELECT DISTINCT 
    t.service_description as missing_id
FROM transactions t
WHERE t.service_description REGEXP '^[0-9]+$'
  AND NOT EXISTS (
      SELECT 1 FROM services s WHERE s.id = t.service_description
  )
ORDER BY CAST(t.service_description AS UNSIGNED);

-- ============================================================
-- 8. CHECK TRANSACTION_SERVICES PIVOT TABLE (Multi-Service)
-- ============================================================
-- Check if pivot table has orphaned service references
SELECT 
    ts.service_id,
    COUNT(*) as usage_count,
    SUM(ts.price_at_time) as total_amount,
    s.name as service_name,
    CASE 
        WHEN s.id IS NULL THEN 'Service Deleted'
        ELSE 'Service Active'
    END as status
FROM transaction_services ts
LEFT JOIN services s ON ts.service_id = s.id
GROUP BY ts.service_id, s.name
HAVING s.id IS NULL
ORDER BY usage_count DESC;

-- ============================================================
-- 9. CURRENT ACTIVE SERVICES LIST
-- ============================================================
-- For reference: what services are currently active
SELECT 
    id,
    name,
    service_code,
    price,
    trans_type,
    status,
    created_at
FROM services
WHERE status = 'Active'
ORDER BY name;

-- ============================================================
-- 10. RECOMMENDATIONS BASED ON FINDINGS
-- ============================================================
-- Run this after reviewing above queries to get cleanup suggestions

-- How many transactions would be affected by each cleanup action:
SELECT 
    'FIX OPTION' as action_type,
    'Transactions Affected' as metric,
    COUNT(*) as count
FROM transactions t
LEFT JOIN services s ON t.service_description = s.id
WHERE s.id IS NULL

UNION ALL

SELECT 
    'Create placeholder services',
    'Unique deleted IDs to restore',
    COUNT(DISTINCT t.service_description)
FROM transactions t
LEFT JOIN services s ON t.service_description = s.id
WHERE s.id IS NULL 
  AND t.service_description REGEXP '^[0-9]+$'

UNION ALL

SELECT 
    'Convert legacy text',
    'Unique text descriptions',
    COUNT(DISTINCT t.service_description)
FROM transactions t
LEFT JOIN services s ON t.service_description = s.id
WHERE s.id IS NULL 
  AND t.service_description IS NOT NULL
  AND NOT (t.service_description REGEXP '^[0-9]+$');

-- ============================================================
-- 11. OPTIONAL CLEANUP - CREATE PLACEHOLDER SERVICES
-- ============================================================
-- WARNING: Only run this if you want to create placeholder services
-- for deleted service IDs

-- This creates "Deleted Service (ID: X)" entries in services table
-- so reports will show them properly

/*
INSERT INTO services (id, name, service_code, price, trans_type, status)
SELECT DISTINCT
    CAST(t.service_description AS UNSIGNED) as id,
    CONCAT('Deleted Service (ID: ', t.service_description, ')') as name,
    CONCAT('DEL-', t.service_description) as service_code,
    0 as price,
    t.transaction_type as trans_type,
    'Inactive' as status
FROM transactions t
LEFT JOIN services s ON t.service_description = s.id
WHERE s.id IS NULL 
  AND t.service_description REGEXP '^[0-9]+$'
  AND CAST(t.service_description AS UNSIGNED) > 0;
*/

-- ============================================================
-- 12. EXPORT DATA FOR MANUAL REVIEW
-- ============================================================
-- Full details of problematic transactions for Excel export
SELECT 
    t.id as 'Transaction ID',
    t.receipt_id as 'Receipt ID',
    t.service_description as 'Service Description/ID',
    CASE 
        WHEN s.id IS NULL AND t.service_description REGEXP '^[0-9]+$' THEN 'Deleted Service'
        WHEN s.id IS NULL AND t.service_description IS NOT NULL THEN 'Legacy Text'
        WHEN t.service_description IS NULL THEN 'NULL'
        ELSE 'Valid'
    END as 'Issue Type',
    t.amount as 'Amount',
    t.transaction_type as 'Type',
    t.customer_name as 'Customer',
    CONCAT(e.first_name, ' ', e.last_name) as 'Employee',
    u.name as 'Recorded By',
    t.payment_method as 'Payment',
    DATE_FORMAT(t.date, '%Y-%m-%d') as 'Transaction Date',
    DATE_FORMAT(t.created_at, '%Y-%m-%d %H:%i') as 'Created At'
FROM transactions t
LEFT JOIN services s ON t.service_description = s.id
LEFT JOIN employees e ON t.employee_id = e.employee_id
LEFT JOIN users u ON t.recorded_by = u.id
WHERE s.id IS NULL
ORDER BY t.created_at DESC;

-- ============================================================
-- END OF TRACE QUERIES
-- ============================================================

/*
USAGE INSTRUCTIONS:
1. Copy queries one by one into phpMyAdmin SQL tab
2. Start with Query #1 to see all problematic transactions
3. Use Query #2 to get summary statistics
4. Use Queries #3-5 to drill into specific issue types
5. Review Query #9 to see current active services
6. Use Query #12 to export data for review in Excel
7. OPTIONAL: Use Query #11 to auto-create placeholder services

INTERPRETATION:
- "Deleted Service" = Service ID exists in transactions but service was deleted
- "Legacy Text" = Old text descriptions, not numeric IDs
- "NULL" = Transactions without any service recorded
*/
