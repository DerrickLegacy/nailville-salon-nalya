-- Verification Queries for Notification System

-- 1. Check if new columns exist and have data
SELECT 
    'Column Check' as check_type,
    COUNT(*) as total_notifications,
    SUM(CASE WHEN action_type IS NOT NULL THEN 1 ELSE 0 END) as has_action_type,
    SUM(CASE WHEN resource_type IS NOT NULL THEN 1 ELSE 0 END) as has_resource_type,
    SUM(CASE WHEN resource_id IS NOT NULL THEN 1 ELSE 0 END) as has_resource_id,
    SUM(CASE WHEN actor_id IS NOT NULL THEN 1 ELSE 0 END) as has_actor_id,
    SUM(CASE WHEN amount IS NOT NULL THEN 1 ELSE 0 END) as has_amount,
    SUM(CASE WHEN receipt_id IS NOT NULL THEN 1 ELSE 0 END) as has_receipt_id,
    SUM(CASE WHEN details IS NOT NULL THEN 1 ELSE 0 END) as has_details
FROM notifications
WHERE type = 'transaction';

-- 2. Sample of complete notifications with all fields
SELECT 
    id,
    title,
    action_type,
    resource_type,
    resource_id,
    actor_id,
    amount,
    receipt_id,
    category,
    priority,
    details,
    created_at
FROM notifications
WHERE type = 'transaction'
AND action_type IS NOT NULL
ORDER BY created_at DESC
LIMIT 5;

-- 3. Check for NULL values that need fixing
SELECT 
    'NULL Check' as check_type,
    COUNT(*) as total_notifications,
    SUM(CASE WHEN action_type IS NULL THEN 1 ELSE 0 END) as null_action_type,
    SUM(CASE WHEN resource_id IS NULL THEN 1 ELSE 0 END) as null_resource_id,
    SUM(CASE WHEN actor_id IS NULL THEN 1 ELSE 0 END) as null_actor_id,
    SUM(CASE WHEN amount IS NULL THEN 1 ELSE 0 END) as null_amount
FROM notifications
WHERE type = 'transaction';

-- 4. Check details JSON structure
SELECT 
    id,
    title,
    JSON_EXTRACT(details, '$.services') as services,
    JSON_EXTRACT(details, '$.payment_method') as payment_method,
    JSON_EXTRACT(details, '$.customer_name') as customer_name,
    JSON_EXTRACT(details, '$.employee') as employee,
    created_at
FROM notifications
WHERE type = 'transaction'
AND details IS NOT NULL
ORDER BY created_at DESC
LIMIT 5;

-- 5. Actor information (who created the notifications)
SELECT 
    n.id,
    n.title,
    n.action_type,
    u.name as actor_name,
    u.email as actor_email,
    n.amount,
    n.created_at
FROM notifications n
LEFT JOIN users u ON n.actor_id = u.id
WHERE n.type = 'transaction'
ORDER BY n.created_at DESC
LIMIT 10;

-- 6. Transaction linkage verification
SELECT 
    n.id as notification_id,
    n.title,
    n.resource_id as transaction_id,
    n.amount as notif_amount,
    t.amount as trans_amount,
    t.transaction_type,
    t.receipt_id,
    CASE 
        WHEN n.amount = t.amount THEN '✓ Match'
        ELSE '✗ Mismatch'
    END as amount_check
FROM notifications n
LEFT JOIN transactions t ON n.resource_id = t.id
WHERE n.type = 'transaction'
AND n.resource_id IS NOT NULL
ORDER BY n.created_at DESC
LIMIT 10;

-- 7. Count by action type
SELECT 
    action_type,
    COUNT(*) as count,
    AVG(amount) as avg_amount
FROM notifications
WHERE type = 'transaction'
AND action_type IS NOT NULL
GROUP BY action_type
ORDER BY count DESC;

-- 8. Recent notifications with full context
SELECT 
    n.id,
    n.title,
    n.message,
    n.action_type,
    n.amount,
    n.receipt_id,
    u.name as performed_by,
    n.priority,
    n.category,
    n.created_at
FROM notifications n
LEFT JOIN users u ON n.actor_id = u.id
WHERE n.type = 'transaction'
ORDER BY n.created_at DESC
LIMIT 10;
