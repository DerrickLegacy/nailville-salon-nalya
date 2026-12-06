-- Test Employee Income Report Query
-- This shows what should appear in "Employee Income Trend Within Today's Time Period"

-- 1. Employee transactions for today
SELECT 
    'Employee' as performer_type,
    CONCAT(e.first_name, ' ', e.last_name) AS name,
    t.employee_id as performer_id,
    COUNT(t.id) AS invoice_count,
    SUM(t.amount) AS total_income
FROM transactions t
INNER JOIN employees e ON t.employee_id = e.employee_id
WHERE t.transaction_type = 'Income'
AND DATE(t.date) = CURDATE()
AND t.employee_id IS NOT NULL
GROUP BY t.employee_id, e.first_name, e.last_name
ORDER BY total_income DESC;

-- 2. Manager/User transactions for today
SELECT 
    'Manager/User' as performer_type,
    u.name AS name,
    t.initiated_by_user_id as performer_id,
    COUNT(t.id) AS invoice_count,
    SUM(t.amount) AS total_income
FROM transactions t
INNER JOIN users u ON t.initiated_by_user_id = u.id
WHERE t.transaction_type = 'Income'
AND DATE(t.date) = CURDATE()
AND t.initiated_by_user_id IS NOT NULL
AND t.employee_id IS NULL
GROUP BY t.initiated_by_user_id, u.name
ORDER BY total_income DESC;

-- 3. Combined view (what the report should show)
SELECT 
    performer_type,
    name,
    invoice_count,
    total_income,
    @rank := @rank + 1 as rank
FROM (
    -- Employee transactions
    SELECT 
        'Employee' as performer_type,
        CONCAT(e.first_name, ' ', e.last_name) AS name,
        COUNT(t.id) AS invoice_count,
        SUM(t.amount) AS total_income
    FROM transactions t
    INNER JOIN employees e ON t.employee_id = e.employee_id
    WHERE t.transaction_type = 'Income'
    AND DATE(t.date) = CURDATE()
    AND t.employee_id IS NOT NULL
    GROUP BY t.employee_id, e.first_name, e.last_name
    
    UNION ALL
    
    -- Manager/User transactions
    SELECT 
        'Manager' as performer_type,
        u.name AS name,
        COUNT(t.id) AS invoice_count,
        SUM(t.amount) AS total_income
    FROM transactions t
    INNER JOIN users u ON t.initiated_by_user_id = u.id
    WHERE t.transaction_type = 'Income'
    AND DATE(t.date) = CURDATE()
    AND t.initiated_by_user_id IS NOT NULL
    AND t.employee_id IS NULL
    GROUP BY t.initiated_by_user_id, u.name
) AS combined
CROSS JOIN (SELECT @rank := 0) r
ORDER BY total_income DESC
LIMIT 10;

-- 4. Verify total matches dashboard
SELECT 
    'Total Check' as check_type,
    SUM(amount) as total_income,
    COUNT(*) as total_transactions
FROM transactions 
WHERE transaction_type = 'Income' 
AND DATE(date) = CURDATE();
