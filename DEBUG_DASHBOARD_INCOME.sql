-- Debug Dashboard Income Mismatch
-- Dashboard shows 310,000 but database shows 180,000 for 2026-12-06

-- 1. Check today's income (what dashboard should show)
SELECT 
    'Today Income (by DATE)' as check_type,
    DATE(date) as transaction_date,
    COUNT(*) as count,
    SUM(amount) as total
FROM transactions 
WHERE transaction_type = 'Income' 
AND DATE(date) = '2026-12-06'
GROUP BY DATE(date);

-- 2. Check if there are transactions with different dates but created today
SELECT 
    'Created today but different date' as check_type,
    DATE(date) as transaction_date,
    DATE(created_at) as created_date,
    COUNT(*) as count,
    SUM(amount) as total
FROM transactions 
WHERE transaction_type = 'Income' 
AND DATE(created_at) = '2026-12-06'
GROUP BY DATE(date), DATE(created_at);

-- 3. List ALL income transactions for 2026-12-06 by date
SELECT 
    id,
    receipt_id,
    amount,
    DATE(date) as transaction_date,
    TIME(date) as transaction_time,
    DATE(created_at) as created_date,
    TIME(created_at) as created_time
FROM transactions 
WHERE transaction_type = 'Income' 
AND DATE(date) = '2026-12-06'
ORDER BY date DESC;

-- 4. Check for any income around 310,000 total
SELECT 
    DATE(date) as transaction_date,
    COUNT(*) as count,
    SUM(amount) as total
FROM transactions 
WHERE transaction_type = 'Income' 
AND DATE(date) >= '2026-12-05'
AND DATE(date) <= '2026-12-06'
GROUP BY DATE(date)
ORDER BY DATE(date) DESC;

-- 5. Check current date/time settings
SELECT 
    NOW() as server_now,
    CURDATE() as server_date,
    CURRENT_TIMESTAMP as server_timestamp,
    @@session.time_zone as session_timezone,
    @@global.time_zone as global_timezone;
