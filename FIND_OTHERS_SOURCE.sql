-- ============================================================
-- INVESTIGATE: Where are "Others" (Service ID 12) coming from?
-- ============================================================
-- User confirmed: Unclassified (NULL) is intentional
-- Problem: "Others" section with 160,000 UGX appearing mysteriously
-- 14 transactions with service_description = '12' (Service "Other")
-- ============================================================

-- Query 1: Show ALL details of the 14 "Other" transactions
SELECT 
    t.id,
    t.receipt_id,
    t.date,
    t.created_at,
    t.amount,
    t.transaction_type,
    t.employee_id,
    e.full_name as employee_name,
    t.recorded_by,
    u.name as recorded_by_user,
    t.customer_name,
    t.payment_method,
    t.service_description,
    s.name as service_name,
    t.notes
FROM transactions t
LEFT JOIN services s ON t.service_description = s.id
LEFT JOIN employees e ON t.employee_id = e.employee_id
LEFT JOIN users u ON t.recorded_by = u.id
WHERE t.service_description = '12'
AND YEAR(t.date) = 2026
AND t.transaction_type = 'Income'
ORDER BY t.created_at DESC;

-- Query 2: Check if these came from the new transaction_services table
-- (maybe multi-service feature is involved?)
SELECT 
    t.id as transaction_id,
    t.receipt_id,
    t.date,
    t.amount,
    t.service_description as old_service_field,
    GROUP_CONCAT(ts.service_id) as new_service_ids,
    GROUP_CONCAT(s.name) as new_service_names,
    GROUP_CONCAT(ts.price_at_time) as prices
FROM transactions t
LEFT JOIN transaction_services ts ON t.id = ts.transaction_id
LEFT JOIN services s ON ts.service_id = s.id
WHERE t.service_description = '12'
AND YEAR(t.date) = 2026
AND t.transaction_type = 'Income'
GROUP BY t.id, t.receipt_id, t.date, t.amount, t.service_description
ORDER BY t.date DESC;

-- Query 3: Check the Service ID 12 details
SELECT 
    id,
    service_code,
    name,
    category_id,
    section_id,
    trans_type,
    price,
    description,
    status,
    created_at,
    updated_at
FROM services
WHERE id = 12;

-- Query 4: Check if there's a pattern in creation dates
SELECT 
    DATE(created_at) as creation_date,
    COUNT(*) as count,
    SUM(amount) as total,
    GROUP_CONCAT(receipt_id) as receipt_ids
FROM transactions
WHERE service_description = '12'
AND YEAR(date) = 2026
AND transaction_type = 'Income'
GROUP BY DATE(created_at)
ORDER BY creation_date DESC;

-- Query 5: Check if specific users are creating these
SELECT 
    recorded_by,
    u.name as user_name,
    COUNT(*) as transaction_count,
    SUM(amount) as total_amount
FROM transactions t
LEFT JOIN users u ON t.recorded_by = u.id
WHERE t.service_description = '12'
AND YEAR(t.date) = 2026
AND t.transaction_type = 'Income'
GROUP BY recorded_by, u.name
ORDER BY transaction_count DESC;

-- Query 6: Compare with Unclassified (NULL) transactions
SELECT 
    'Service ID 12 (Other)' as type,
    COUNT(*) as count,
    SUM(amount) as total,
    MIN(created_at) as first_created,
    MAX(created_at) as last_created
FROM transactions
WHERE service_description = '12'
AND YEAR(date) = 2026
AND transaction_type = 'Income'

UNION ALL

SELECT 
    'NULL (Unclassified)' as type,
    COUNT(*) as count,
    SUM(amount) as total,
    MIN(created_at) as first_created,
    MAX(created_at) as last_created
FROM transactions
WHERE service_description IS NULL
AND YEAR(date) = 2026
AND transaction_type = 'Income';

-- Query 7: Check if there's JavaScript or form default setting service to 12
-- This query shows receipts close to each other - maybe a pattern?
SELECT 
    t1.id,
    t1.receipt_id,
    t1.date,
    t1.amount,
    t1.service_description,
    s.name as service_name,
    t1.created_at,
    CASE 
        WHEN t1.service_description = '12' THEN 'Service 12'
        WHEN t1.service_description IS NULL THEN 'NULL'
        ELSE 'Other Service'
    END as service_type
FROM transactions t1
LEFT JOIN services s ON t1.service_description = s.id
WHERE YEAR(t1.date) = 2026
AND t1.transaction_type = 'Income'
AND (t1.service_description = '12' OR t1.service_description IS NULL)
ORDER BY t1.created_at DESC
LIMIT 50;

-- ============================================================
-- HYPOTHESIS TO TEST:
-- ============================================================
-- 1. Maybe there's a form dropdown that defaults to Service ID 12
-- 2. Maybe when multi-service is NOT used, it defaults to 12
-- 3. Maybe old transactions were migrated with service_description = 12
-- 4. Maybe certain transaction types auto-select service 12
-- ============================================================
