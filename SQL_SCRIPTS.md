# Useful SQL Scripts - Transaction System

## Setup & Configuration

### 1. Enable Transaction Initiation for Specific Users
```sql
-- Enable for specific user by email
UPDATE users 
SET can_initiate_transactions = 1 
WHERE email = 'manager@example.com';

-- Enable for multiple users
UPDATE users 
SET can_initiate_transactions = 1 
WHERE email IN ('manager1@example.com', 'manager2@example.com', 'manager3@example.com');

-- Enable for all admins
UPDATE users 
SET can_initiate_transactions = 1 
WHERE admin = 1;

-- Enable for specific user IDs
UPDATE users 
SET can_initiate_transactions = 1 
WHERE id IN (1, 2, 3);
```

### 2. Disable Transaction Initiation
```sql
-- Disable for specific user
UPDATE users 
SET can_initiate_transactions = 0 
WHERE email = 'user@example.com';

-- Disable for all non-admins
UPDATE users 
SET can_initiate_transactions = 0 
WHERE admin = 0;
```

### 3. Check Current Settings
```sql
-- List all users who can initiate transactions
SELECT 
    id,
    name,
    email,
    admin,
    can_initiate_transactions,
    activity
FROM users
WHERE can_initiate_transactions = 1
ORDER BY name;

-- List all active users who can initiate transactions
SELECT 
    id,
    name,
    email,
    admin
FROM users
WHERE can_initiate_transactions = 1 
AND activity = 'Active'
ORDER BY name;
```

## Activity Log Queries

### 1. Recent Activity Overview
```sql
-- Last 50 activities
SELECT 
    al.id,
    u.name as user_name,
    al.action,
    SUBSTRING_INDEX(al.model_type, '\\', -1) as model,
    al.model_id,
    al.created_at
FROM activity_logs al
LEFT JOIN users u ON al.user_id = u.id
ORDER BY al.created_at DESC
LIMIT 50;
```

### 2. Login/Logout Activity
```sql
-- All logins today
SELECT 
    u.name,
    al.ip_address,
    al.created_at as login_time
FROM activity_logs al
JOIN users u ON al.user_id = u.id
WHERE al.action = 'login'
AND DATE(al.created_at) = CURDATE()
ORDER BY al.created_at DESC;

-- User login history (last 30 days)
SELECT 
    u.name,
    al.action,
    al.ip_address,
    al.created_at
FROM activity_logs al
JOIN users u ON al.user_id = u.id
WHERE al.action IN ('login', 'logout')
AND al.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
ORDER BY al.created_at DESC;

-- Count logins per user (this month)
SELECT 
    u.name,
    COUNT(*) as login_count
FROM activity_logs al
JOIN users u ON al.user_id = u.id
WHERE al.action = 'login'
AND al.created_at >= DATE_FORMAT(NOW(), '%Y-%m-01')
GROUP BY u.name
ORDER BY login_count DESC;
```

### 3. Transaction Activity
```sql
-- All transaction creates today
SELECT 
    al.id,
    u.name as created_by,
    JSON_EXTRACT(al.new_values, '$.amount') as amount,
    JSON_EXTRACT(al.new_values, '$.transaction_type') as type,
    al.created_at
FROM activity_logs al
JOIN users u ON al.user_id = u.id
WHERE al.action = 'create'
AND al.model_type LIKE '%Transaction%'
AND DATE(al.created_at) = CURDATE()
ORDER BY al.created_at DESC;

-- All transaction updates (last 7 days)
SELECT 
    al.id,
    u.name as updated_by,
    al.model_id as transaction_id,
    al.old_values,
    al.new_values,
    al.created_at
FROM activity_logs al
JOIN users u ON al.user_id = u.id
WHERE al.action = 'update'
AND al.model_type LIKE '%Transaction%'
AND al.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
ORDER BY al.created_at DESC;

-- All transaction deletes
SELECT 
    al.id,
    u.name as deleted_by,
    JSON_EXTRACT(al.old_values, '$.amount') as amount,
    JSON_EXTRACT(al.old_values, '$.receipt_id') as receipt_id,
    al.ip_address,
    al.created_at as deleted_at
FROM activity_logs al
JOIN users u ON al.user_id = u.id
WHERE al.action = 'delete'
AND al.model_type LIKE '%Transaction%'
ORDER BY al.created_at DESC;
```

### 4. Employee Activity
```sql
-- Employee creates/updates/deletes
SELECT 
    al.id,
    u.name as performed_by,
    al.action,
    JSON_EXTRACT(al.new_values, '$.first_name') as employee_first_name,
    JSON_EXTRACT(al.new_values, '$.last_name') as employee_last_name,
    al.created_at
FROM activity_logs al
JOIN users u ON al.user_id = u.id
WHERE al.model_type LIKE '%Employee%'
ORDER BY al.created_at DESC
LIMIT 50;
```

### 5. User Activity (System Users)
```sql
-- System user changes
SELECT 
    al.id,
    u.name as changed_by,
    al.action,
    JSON_EXTRACT(al.new_values, '$.name') as user_name,
    JSON_EXTRACT(al.new_values, '$.email') as email,
    al.created_at
FROM activity_logs al
JOIN users u ON al.user_id = u.id
WHERE al.model_type LIKE '%User%'
AND al.action IN ('create', 'update', 'delete')
ORDER BY al.created_at DESC
LIMIT 50;
```

### 6. Activity by Specific User
```sql
-- All actions by specific user (replace with actual user_id)
SELECT 
    al.action,
    SUBSTRING_INDEX(al.model_type, '\\', -1) as model,
    al.model_id,
    al.created_at
FROM activity_logs al
WHERE al.user_id = 1  -- Replace with actual user ID
ORDER BY al.created_at DESC;

-- Activity count by user (last 30 days)
SELECT 
    u.name,
    al.action,
    COUNT(*) as count
FROM activity_logs al
JOIN users u ON al.user_id = u.id
WHERE al.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
GROUP BY u.name, al.action
ORDER BY u.name, al.action;
```

### 7. Suspicious Activity Detection
```sql
-- Multiple deletes in short time (possible fraud)
SELECT 
    u.name,
    COUNT(*) as delete_count,
    MIN(al.created_at) as first_delete,
    MAX(al.created_at) as last_delete,
    TIMESTAMPDIFF(MINUTE, MIN(al.created_at), MAX(al.created_at)) as minutes_span
FROM activity_logs al
JOIN users u ON al.user_id = u.id
WHERE al.action = 'delete'
AND al.created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)
GROUP BY u.name
HAVING delete_count >= 5
ORDER BY delete_count DESC;

-- Large amount changes in transactions
SELECT 
    al.id,
    u.name as changed_by,
    JSON_EXTRACT(al.old_values, '$.amount') as old_amount,
    JSON_EXTRACT(al.new_values, '$.amount') as new_amount,
    (JSON_EXTRACT(al.new_values, '$.amount') - JSON_EXTRACT(al.old_values, '$.amount')) as difference,
    al.created_at
FROM activity_logs al
JOIN users u ON al.user_id = u.id
WHERE al.action = 'update'
AND al.model_type LIKE '%Transaction%'
AND ABS(JSON_EXTRACT(al.new_values, '$.amount') - JSON_EXTRACT(al.old_values, '$.amount')) > 100000
ORDER BY difference DESC;

-- After-hours activity (outside 8 AM - 8 PM)
SELECT 
    u.name,
    al.action,
    SUBSTRING_INDEX(al.model_type, '\\', -1) as model,
    al.created_at,
    HOUR(al.created_at) as hour
FROM activity_logs al
JOIN users u ON al.user_id = u.id
WHERE (HOUR(al.created_at) < 8 OR HOUR(al.created_at) > 20)
AND al.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
ORDER BY al.created_at DESC;
```

## Transaction Queries

### 1. Transactions by System Users vs Employees
```sql
-- Count transactions initiated by system users (employee_id IS NULL)
SELECT 
    u.name as recorded_by,
    t.transaction_type,
    COUNT(*) as count,
    SUM(t.amount) as total_amount
FROM transactions t
JOIN users u ON t.recorded_by = u.id
WHERE t.employee_id IS NULL
GROUP BY u.name, t.transaction_type
ORDER BY count DESC;

-- Count transactions initiated by employees
SELECT 
    CONCAT(e.first_name, ' ', e.last_name) as employee_name,
    t.transaction_type,
    COUNT(*) as count,
    SUM(t.amount) as total_amount
FROM transactions t
JOIN employees e ON t.employee_id = e.employee_id
GROUP BY e.employee_id, t.transaction_type
ORDER BY count DESC;
```

### 2. Recent Transactions
```sql
-- Last 50 transactions with created_at timestamp
SELECT 
    t.id,
    t.receipt_id,
    t.transaction_type,
    t.amount,
    CONCAT(e.first_name, ' ', IFNULL(e.last_name, '')) as initiated_by_employee,
    u.name as recorded_by_user,
    t.created_at
FROM transactions t
LEFT JOIN employees e ON t.employee_id = e.employee_id
JOIN users u ON t.recorded_by = u.id
ORDER BY t.created_at DESC
LIMIT 50;
```

## Database Maintenance

### 1. Activity Log Statistics
```sql
-- Total records
SELECT COUNT(*) as total_logs FROM activity_logs;

-- Records by action type
SELECT action, COUNT(*) as count 
FROM activity_logs 
GROUP BY action 
ORDER BY count DESC;

-- Records by model type
SELECT 
    SUBSTRING_INDEX(model_type, '\\', -1) as model,
    COUNT(*) as count
FROM activity_logs
GROUP BY model_type
ORDER BY count DESC;

-- Database size
SELECT 
    table_name,
    ROUND(((data_length + index_length) / 1024 / 1024), 2) AS size_mb
FROM information_schema.TABLES
WHERE table_schema = DATABASE()
AND table_name IN ('activity_logs', 'transactions', 'employees', 'users')
ORDER BY size_mb DESC;
```

### 2. Archive Old Activity Logs
```sql
-- Create archive table (run once)
CREATE TABLE activity_logs_archive LIKE activity_logs;

-- Move logs older than 1 year to archive
INSERT INTO activity_logs_archive 
SELECT * FROM activity_logs 
WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 YEAR);

-- Verify archive
SELECT COUNT(*) FROM activity_logs_archive;

-- Delete archived records from main table
DELETE FROM activity_logs 
WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 YEAR);

-- Optimize table
OPTIMIZE TABLE activity_logs;
```

### 3. Cleanup Test Data
```sql
-- Delete test transactions (be careful!)
DELETE FROM transactions 
WHERE customer_name = 'Test Customer' 
OR notes LIKE '%test%';

-- Delete test users (be careful!)
DELETE FROM users 
WHERE email LIKE '%test%' 
OR name LIKE '%Test%';
```

## Reports

### 1. Daily Activity Summary
```sql
-- Activity summary for today
SELECT 
    al.action,
    SUBSTRING_INDEX(al.model_type, '\\', -1) as model,
    COUNT(*) as count
FROM activity_logs al
WHERE DATE(al.created_at) = CURDATE()
GROUP BY al.action, model
ORDER BY count DESC;
```

### 2. User Activity Report (Last 30 Days)
```sql
SELECT 
    u.name,
    SUM(CASE WHEN al.action = 'login' THEN 1 ELSE 0 END) as logins,
    SUM(CASE WHEN al.action = 'create' THEN 1 ELSE 0 END) as creates,
    SUM(CASE WHEN al.action = 'update' THEN 1 ELSE 0 END) as updates,
    SUM(CASE WHEN al.action = 'delete' THEN 1 ELSE 0 END) as deletes,
    COUNT(*) as total_actions
FROM activity_logs al
JOIN users u ON al.user_id = u.id
WHERE al.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
GROUP BY u.name
ORDER BY total_actions DESC;
```

### 3. Transaction Activity Report
```sql
SELECT 
    DATE(al.created_at) as date,
    SUM(CASE WHEN al.action = 'create' THEN 1 ELSE 0 END) as created,
    SUM(CASE WHEN al.action = 'update' THEN 1 ELSE 0 END) as updated,
    SUM(CASE WHEN al.action = 'delete' THEN 1 ELSE 0 END) as deleted
FROM activity_logs al
WHERE al.model_type LIKE '%Transaction%'
AND al.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
GROUP BY DATE(al.created_at)
ORDER BY date DESC;
```

## Backup & Restore

### 1. Backup Activity Logs
```bash
# Command line
mysqldump -u username -p database_name activity_logs > activity_logs_backup.sql
```

### 2. Backup All Tables
```bash
# Command line
mysqldump -u username -p database_name > full_backup.sql
```

### 3. Restore from Backup
```bash
# Command line
mysql -u username -p database_name < backup.sql
```

## Tips

1. Always test queries on a copy of the database first
2. Use WHERE clauses to limit results
3. Add LIMIT to prevent overwhelming results
4. Create indexes on frequently queried columns
5. Regular backups before making bulk changes
6. Use transactions for critical updates:
   ```sql
   START TRANSACTION;
   -- Your queries here
   COMMIT;  -- or ROLLBACK if something went wrong
   ```
