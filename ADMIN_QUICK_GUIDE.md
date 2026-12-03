# Administrator Quick Reference Guide

## Managing System Users for Transactions

### How to Allow a System User to Initiate Transactions

1. Navigate to **Admin > Users** (`/admin/users`)
2. Find the user you want to enable
3. Click **Edit** button
4. Check the box: **"Can Initiate Transactions"**
5. Click **Save**

✅ This user will now appear in transaction "Initiated By" dropdowns

### How to Create a New System User Who Can Initiate Transactions

1. Navigate to **Admin > Users** (`/admin/users`)
2. Click **Create System User**
3. Fill in:
   - Name
   - Email
   - Password
   - User Role (Admin or Normal User)
4. **Check** the box: **"Can Initiate Transactions"**
5. Click **Save**

## Viewing Activity Logs

### How to Access Activity Logs

1. Navigate to **Admin > Activity Logs** (`/admin/activity-logs`)
2. View all system activities in chronological order

### What Activities Are Logged?

- 🟣 **Login** - User login events
- ⚫ **Logout** - User logout events
- 🟢 **Create** - New records created
- 🔵 **Update** - Existing records modified
- 🔴 **Delete** - Records deleted

### Filtering Activity Logs

**Filter by Action Type:**
- Select action from dropdown (Login, Logout, Create, Update, Delete)
- Click "Apply Filters"

**Filter by Model:**
- Select model type (Transaction, Employee, User)
- Click "Apply Filters"

**Filter by Date Range:**
- Select "From Date" and "To Date"
- Click "Apply Filters"

**Reset Filters:**
- Click "Reset" button to clear all filters

### Viewing Detailed Changes

1. Find an "Update" action in the activity log
2. Click **"View Details"** button
3. Modal shows:
   - Who made the change
   - When it happened
   - IP address and browser used
   - **Before/After values** for each changed field

## Understanding Transaction Timestamps

### Date Display Format

Transactions now show **created_at** timestamp instead of just date:

**Old Format:** 30 Jun 2026  
**New Format:** 2026-12-03 20:42

This shows:
- Exact date (YYYY-MM-DD)
- Exact time (HH:MM)

### Why This Matters

- Better audit trail
- Track when transactions were actually recorded
- Identify patterns (peak hours, late entries, etc.)

## Managing Employees vs System Users

### Employees (from Employee Management)
- Salon staff (nail technicians, beauticians, etc.)
- Always appear in transaction dropdowns
- Managed at `/settings/user-management`

### System Users (Managers/Admins)
- Administrative staff
- Only appear in dropdowns if **"Can Initiate Transactions"** is enabled
- Managed at `/admin/users`
- Shows as "Name (Manager)" in dropdowns

## Common Administrative Tasks

### Task 1: Enable Transaction Initiation for All Managers

**Method 1: Via UI** (Recommended)
1. Go to `/admin/users`
2. For each manager, click Edit
3. Check "Can Initiate Transactions"
4. Save

**Method 2: Via Database**
```sql
UPDATE users 
SET can_initiate_transactions = 1 
WHERE admin = 1;
```

### Task 2: Investigate Suspicious Activity

1. Go to `/admin/activity-logs`
2. Filter by action type (e.g., "delete")
3. Look for unusual patterns:
   - Multiple deletions in short time
   - Large amount changes
   - Actions from unusual IP addresses
4. Click "View Details" to see exact changes

### Task 3: Track User Activity

1. Go to `/admin/activity-logs`
2. Note the user column
3. Look for specific user's actions
4. Check login/logout times
5. Review what changes they made

### Task 4: Audit Trail for Deleted Transactions

1. Go to `/admin/activity-logs`
2. Filter by Action: "delete"
3. Filter by Model: "Transaction"
4. Click "View Details" on deleted transaction
5. See who deleted it, when, and original values

## Security Best Practices

### 1. Regular Log Review
- Check activity logs weekly
- Look for unusual patterns
- Investigate unauthorized access attempts

### 2. Limit Transaction Initiation
- Only enable "Can Initiate Transactions" for trusted users
- Managers who actually need to record transactions
- Not all system users need this permission

### 3. Monitor Large Transactions
- Review transactions with unusually high amounts
- Check activity logs for modifications
- Verify with the initiator if suspicious

### 4. Track Login Times
- Monitor login/logout patterns
- Look for access outside business hours
- Investigate logins from unusual locations (IP)

## User Management Settings

### Default Page Length
- User management table shows **10 records** by default
- Can increase to 25, 50, 100, 250, or 500 records per page

### Changing Page Length
1. At bottom of table, find "Show X entries" dropdown
2. Select desired number
3. Table updates automatically

## Troubleshooting

### System User Doesn't Appear in Transaction Dropdown

**Check:**
1. User has `can_initiate_transactions` enabled
2. User status is "Active" (not inactive)
3. Clear cache: Browser refresh (Ctrl+F5)

**Fix:**
```sql
-- Check status
SELECT id, name, email, activity, can_initiate_transactions 
FROM users 
WHERE id = [USER_ID];

-- Enable if needed
UPDATE users 
SET can_initiate_transactions = 1, activity = 'Active' 
WHERE id = [USER_ID];
```

### Activity Logs Not Recording

**Check:**
1. User is logged in (not guest)
2. Table exists: `SHOW TABLES LIKE 'activity_logs'`
3. Check Laravel logs: `storage/logs/laravel.log`

### Date Not Showing Time

**Fix:**
1. Clear browser cache (Ctrl+Shift+Delete)
2. Hard refresh (Ctrl+F5)
3. Clear Laravel cache:
```bash
php artisan view:clear
php artisan cache:clear
```

### Can't Access Activity Logs

**Error:** 403 Forbidden

**Fix:**
- Only admin users can access activity logs
- Check user has `admin = 1` in database:
```sql
SELECT id, name, email, admin FROM users WHERE id = [YOUR_ID];

-- Make user admin if needed
UPDATE users SET admin = 1 WHERE id = [YOUR_ID];
```

## Quick SQL Queries for Admins

### View Recent Activity (Last 24 Hours)
```sql
SELECT 
    al.id,
    u.name as user_name,
    al.action,
    al.model_type,
    al.created_at
FROM activity_logs al
LEFT JOIN users u ON al.user_id = u.id
WHERE al.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
ORDER BY al.created_at DESC;
```

### Count Actions by User (This Month)
```sql
SELECT 
    u.name,
    al.action,
    COUNT(*) as count
FROM activity_logs al
JOIN users u ON al.user_id = u.id
WHERE al.created_at >= DATE_FORMAT(NOW(), '%Y-%m-01')
GROUP BY u.name, al.action
ORDER BY u.name, al.action;
```

### Find All Deleted Transactions
```sql
SELECT 
    al.id,
    u.name as deleted_by,
    al.old_values,
    al.ip_address,
    al.created_at as deleted_at
FROM activity_logs al
JOIN users u ON al.user_id = u.id
WHERE al.action = 'delete' 
AND al.model_type LIKE '%Transaction%'
ORDER BY al.created_at DESC;
```

### Users Who Can Initiate Transactions
```sql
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
```

## Contact & Support

For technical issues:
1. Check `storage/logs/laravel.log` for errors
2. Review this guide for common solutions
3. Contact system administrator

For feature requests:
- Document the requirement
- Discuss with management
- Submit to development team
