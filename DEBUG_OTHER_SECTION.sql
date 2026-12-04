-- ============================================================
-- DEBUG: Finding the 160,000 "Other" Amount in Reports
-- ============================================================
-- Your query returns 110,000 for NULL service_description
-- Interface shows 160,000 as "Other"
-- Difference: 50,000 UGX is coming from somewhere else
-- ============================================================

-- IMPORTANT: The report uses 'date' field, not 'created_at'
-- Make sure you're checking the right field!

-- Query 1: NULL service_description using DATE field (like the report does)
SELECT 
    'NULL service using DATE field' as label,
    COUNT(*) as count,
    SUM(amount) as total
FROM transactions 
WHERE service_description IS NULL 
AND YEAR(date) = 2026 
AND transaction_type = 'Income';

-- Query 2: Check if there's service ID 12 (which is "Other" service)
SELECT 
    'Service ID 12 (Other)' as label,
    COUNT(*) as count,
    SUM(amount) as total
FROM transactions 
WHERE service_description = '12'
AND YEAR(date) = 2026 
AND transaction_type = 'Income';

-- Query 3: Find ALL transactions that might be grouped as "Other" or "Unknown"
-- This checks: NULL, deleted services, or service with section_id = 4 (Others section)
SELECT 
    t.service_description,
    s.name as service_name,
    s.section_id,
    sec.name as section_name,
    COUNT(*) as transaction_count,
    SUM(t.amount) as total_amount
FROM transactions t
LEFT JOIN services s ON t.service_description = s.id
LEFT JOIN sections sec ON s.section_id = sec.id
WHERE YEAR(t.date) = 2026
AND t.transaction_type = 'Income'
AND (
    t.service_description IS NULL 
    OR s.id IS NULL
    OR sec.id = 4
    OR sec.name = 'Others'
    OR sec.name IS NULL
)
GROUP BY t.service_description, s.name, s.section_id, sec.name
ORDER BY total_amount DESC;

-- Query 4: Check if the difference is in the date range filter
-- Maybe some transactions have date in 2026 but created_at in different year?
SELECT 
    'Transactions with date vs created_at mismatch' as label,
    COUNT(*) as count,
    SUM(amount) as total
FROM transactions
WHERE service_description IS NULL
AND transaction_type = 'Income'
AND (
    (YEAR(date) = 2026 AND YEAR(created_at) != 2026)
    OR (YEAR(date) != 2026 AND YEAR(created_at) = 2026)
);

-- Query 5: What transactions have service_description pointing to non-existent services?
SELECT 
    'Non-existent service IDs' as label,
    t.service_description,
    COUNT(*) as count,
    SUM(t.amount) as total
FROM transactions t
LEFT JOIN services s ON t.service_description = s.id
WHERE s.id IS NULL
AND t.service_description IS NOT NULL
AND YEAR(t.date) = 2026
AND t.transaction_type = 'Income'
GROUP BY t.service_description
ORDER BY total DESC;

-- Query 6: COMPREHENSIVE - All problematic transactions in 2026
SELECT 
    t.id,
    t.receipt_id,
    t.date,
    DATE(t.created_at) as created_date,
    t.amount,
    t.service_description,
    s.id as service_id,
    s.name as service_name,
    s.section_id,
    sec.name as section_name,
    CASE 
        WHEN t.service_description IS NULL THEN 'NULL'
        WHEN s.id IS NULL THEN 'Service Deleted'
        WHEN s.section_id = 4 THEN 'Section=Others'
        WHEN sec.name = 'Others' THEN 'Others Section'
        WHEN sec.id IS NULL THEN 'No Section'
        ELSE 'Normal'
    END as grouping_reason
FROM transactions t
LEFT JOIN services s ON t.service_description = s.id
LEFT JOIN sections sec ON s.section_id = sec.id
WHERE YEAR(t.date) = 2026
AND t.transaction_type = 'Income'
AND (
    t.service_description IS NULL 
    OR s.id IS NULL
    OR sec.id = 4
    OR sec.name = 'Others'
    OR sec.name IS NULL
)
ORDER BY t.date DESC;

-- Query 7: Summary by grouping reason
SELECT 
    CASE 
        WHEN t.service_description IS NULL THEN 'NULL service_description'
        WHEN s.id IS NULL THEN 'Service Deleted/Invalid ID'
        WHEN s.section_id = 4 THEN 'Section: Others (ID=4)'
        WHEN sec.name = 'Others' THEN 'Section: Others (by name)'
        WHEN sec.id IS NULL THEN 'Service has no section'
        ELSE 'Valid'
    END as grouping_reason,
    COUNT(*) as transaction_count,
    SUM(t.amount) as total_amount
FROM transactions t
LEFT JOIN services s ON t.service_description = s.id
LEFT JOIN sections sec ON s.section_id = sec.id
WHERE YEAR(t.date) = 2026
AND t.transaction_type = 'Income'
GROUP BY grouping_reason
HAVING grouping_reason != 'Valid'
ORDER BY total_amount DESC;

-- ============================================================
-- FINDING THE EXACT 160,000
-- ============================================================

-- This should give you the exact breakdown
-- Run this and sum all amounts that would be grouped as "Other"
SELECT 
    t.service_description,
    s.name,
    sec.name as section,
    SUM(t.amount) as amount
FROM transactions t
LEFT JOIN services s ON t.service_description = s.id
LEFT JOIN sections sec ON s.section_id = sec.id
WHERE YEAR(t.date) = 2026
AND t.transaction_type = 'Income'
GROUP BY t.service_description, s.name, sec.name
HAVING 
    sec.name = 'Others' 
    OR sec.name IS NULL
    OR t.service_description IS NULL
ORDER BY amount DESC;
