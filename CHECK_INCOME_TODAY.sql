-- Check today's income transactions

-- 1. Check transactions created today by created_at
SELECT 
    'By created_at' as filter_type,
    COUNT(*) as count,
    SUM(amount) as total_amount
FROM transactions 
WHERE transaction_type = 'Income' 
AND DATE(created_at) = CURDATE();

-- 2. Check transactions by date field
SELECT 
    'By date field' as filter_type,
    COUNT(*) as count,
    SUM(amount) as total_amount
FROM transactions 
WHERE transaction_type = 'Income' 
AND DATE(date) = CURDATE();

-- 3. Show recent income transactions with both dates
SELECT 
    id,
    amount,
    transaction_type,
    DATE(date) as transaction_date,
    DATE(created_at) as created_date,
    TIME(created_at) as created_time,
    receipt_id,
    customer_name
FROM transactions 
WHERE transaction_type = 'Income'
ORDER BY created_at DESC 
LIMIT 10;

-- 4. Check timezone of dates
SELECT 
    NOW() as server_now,
    CURDATE() as server_date,
    CURRENT_TIMESTAMP as server_timestamp;
