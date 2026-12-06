-- Backfill Notification Data
-- This SQL updates existing notifications to populate the new enhanced columns

-- Step 1: Update transaction notifications with action_type, resource_type, and resource_id
UPDATE notifications n
INNER JOIN transactions t ON JSON_EXTRACT(n.data, '$.transaction_id') = t.id
SET 
    n.action_type = CASE 
        WHEN JSON_EXTRACT(n.data, '$.action') = 'create' THEN 'created'
        WHEN JSON_EXTRACT(n.data, '$.action') = 'update' THEN 'updated'
        WHEN JSON_EXTRACT(n.data, '$.action') = 'delete' THEN 'deleted'
        ELSE 'created'
    END,
    n.resource_type = 'transaction',
    n.resource_id = t.id,
    n.amount = t.amount,
    n.receipt_id = t.receipt_id
WHERE n.type = 'transaction' 
AND n.action_type IS NULL;

-- Step 2: Set actor_id for notifications (use recorded_by from transactions)
UPDATE notifications n
INNER JOIN transactions t ON n.resource_id = t.id
SET n.actor_id = t.recorded_by
WHERE n.type = 'transaction' 
AND n.actor_id IS NULL
AND n.resource_type = 'transaction';

-- Step 3: Populate details JSON for transaction notifications
UPDATE notifications n
INNER JOIN transactions t ON n.resource_id = t.id
LEFT JOIN users u ON t.recorded_by = u.id
LEFT JOIN employees e ON t.employee_id = e.id
SET n.details = JSON_OBJECT(
    'payment_method', t.payment_method,
    'customer_name', COALESCE(t.customer_name, 'Walk-in Customer'),
    'transaction_type', t.transaction_type,
    'created_by', COALESCE(u.name, 'Unknown'),
    'employee', COALESCE(e.name, 'N/A')
)
WHERE n.type = 'transaction' 
AND n.resource_type = 'transaction'
AND (n.details IS NULL OR JSON_LENGTH(n.details) = 0);

-- Step 4: Add services to details for notifications
UPDATE notifications n
INNER JOIN transactions t ON n.resource_id = t.id
INNER JOIN (
    SELECT 
        ts.transaction_id,
        JSON_ARRAYAGG(s.name) as service_names
    FROM transaction_service ts
    INNER JOIN services s ON ts.service_id = s.id
    GROUP BY ts.transaction_id
) services ON t.id = services.transaction_id
SET n.details = JSON_SET(
    COALESCE(n.details, '{}'),
    '$.services',
    services.service_names
)
WHERE n.type = 'transaction' 
AND n.resource_type = 'transaction';

-- Step 5: Update priority for deleted transactions
UPDATE notifications 
SET priority = 'high'
WHERE action_type = 'deleted' 
AND priority = 'medium';

-- Step 6: Fix NULL titles and messages
UPDATE notifications
SET 
    title = CONCAT('New ', UPPER(category), ' Transaction'),
    message = CONCAT('A new ', category, ' transaction has been recorded.')
WHERE title IS NULL OR title = ''
AND type = 'transaction';

-- Verification query - Check updated notifications
SELECT 
    id,
    type,
    action_type,
    resource_type,
    resource_id,
    actor_id,
    amount,
    receipt_id,
    title,
    category,
    priority,
    details,
    created_at
FROM notifications 
WHERE type = 'transaction'
ORDER BY created_at DESC 
LIMIT 20;
