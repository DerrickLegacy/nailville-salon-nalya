# Testing Checklist - Transaction System Updates

## Pre-Deployment Verification (Local)

### 1. Database Migrations ✓
- [x] Migration `2026_12_03_210658_create_activity_logs_table.php` - DONE
- [x] Migration `2026_12_03_213145_add_can_initiate_transactions_to_users_table.php` - DONE
- [x] Tables created successfully
- [x] No migration errors

**Verify:**
```sql
-- Check activity_logs table exists
SHOW TABLES LIKE 'activity_logs';

-- Check structure
DESCRIBE activity_logs;

-- Check users table has new column
DESCRIBE users;
-- Should see: can_initiate_transactions | tinyint(1)
```

### 2. System User Flagging

**Test Steps:**
1. Navigate to `/admin/users`
2. Click "Create System User"
3. Fill in name, email, password
4. **Check** the "Can Initiate Transactions" checkbox
5. Save

**Expected Result:**
- User created successfully
- Checkbox value saved in database

**Verify in Database:**
```sql
SELECT id, name, email, can_initiate_transactions 
FROM users 
WHERE id = [NEW_USER_ID];
-- Should show: can_initiate_transactions = 1
```

### 3. Transaction Form Dropdown

**Test Steps:**
1. Navigate to `/transactions/expense`
2. Click "Add Transaction"
3. Look at "Initiated By (On Behalf of)" dropdown

**Expected Result:**
- Two sections: "Employees" and "Managers / System Users"
- Only users with `can_initiate_transactions = 1` appear in Managers section
- Users show as "Name (Manager)"

**Test Creation:**
1. Select a manager from dropdown
2. Fill in all required fields
3. Submit form

**Expected Result:**
- Transaction saved successfully
- `employee_id` in database is NULL (for system users)
- `recorded_by` shows current logged-in user

**Verify in Database:**
```sql
SELECT id, employee_id, recorded_by, transaction_type, amount, created_at 
FROM transactions 
ORDER BY id DESC 
LIMIT 1;
-- employee_id should be NULL if system user was selected
```

### 4. Date/Time Display

**Test Steps:**
1. Navigate to `/transactions/expense` or `/transactions/income`
2. Look at the first column of the table

**Expected Result:**
- Date column shows format: `2026-12-03 20:42`
- Shows BOTH date and time
- NOT showing: "30 Jun 2026"

**Test Ordering:**
- Newest records should appear at the top
- Scroll down to see older records at bottom

### 5. Activity Logging - Login

**Test Steps:**
1. Log out if logged in
2. Log in with any user account
3. Navigate to `/admin/activity-logs` (as admin)

**Expected Result:**
- New log entry with:
  - Action: "login" (purple badge)
  - User: Your username
  - Model: User
  - IP address shown
  - Timestamp shown

**Verify in Database:**
```sql
SELECT * FROM activity_logs 
WHERE action = 'login' 
ORDER BY created_at DESC 
LIMIT 1;
-- Should show your recent login
```

### 6. Activity Logging - Transaction CRUD

**Test Create:**
1. Create a new transaction
2. Check `/admin/activity-logs`

**Expected Result:**
- Action: "create" (green badge)
- Model: Transaction
- new_values shows transaction data

**Test Update:**
1. Edit an existing transaction
2. Change amount from 50000 to 55000
3. Save
4. Check `/admin/activity-logs`

**Expected Result:**
- Action: "update" (blue badge)
- old_values shows: amount: 50000
- new_values shows: amount: 55000

**Test Delete:**
1. Delete a transaction
2. Check `/admin/activity-logs`

**Expected Result:**
- Action: "delete" (red badge)
- old_values shows deleted transaction data

### 7. Activity Logging - Employee CRUD

**Test Steps:**
1. Create a new employee at `/settings/user-management`
2. Edit the employee
3. Delete (deactivate) the employee
4. Check `/admin/activity-logs` after each action

**Expected Result:**
- Three log entries (create, update, delete)
- Each shows appropriate before/after values

### 8. Activity Logging - User CRUD

**Test Steps:**
1. Create a new system user at `/admin/users`
2. Edit the user (change name or toggle checkbox)
3. Check `/admin/activity-logs`

**Expected Result:**
- Logs show user changes
- Sensitive fields (password) NOT logged

### 9. Activity Log Filters

**Test Steps:**
1. Go to `/admin/activity-logs`
2. Try each filter:
   - Filter by Action: Select "create"
   - Filter by Action: Select "login"
   - Filter by Model: Select "Transaction"
   - Filter by Date: Set date range
3. Click "Apply Filters"

**Expected Result:**
- Table updates to show only matching records
- Filters work correctly

**Test Reset:**
- Click "Reset" button
- All filters cleared
- Full list shown again

### 10. Activity Log Details Modal

**Test Steps:**
1. Go to `/admin/activity-logs`
2. Find an "update" action
3. Click "View Details"

**Expected Result:**
- Modal opens
- Shows complete information:
  - User who made change
  - Action type
  - IP address
  - User agent
  - **Changes section** showing:
    - Field name
    - Old value → New value

### 11. User Management Table

**Test Steps:**
1. Go to `/settings/user-management`
2. Check page length dropdown

**Expected Result:**
- Shows 10 records by default (not 25)
- Length menu has options: 10, 25, 50, 100, 250, 500

### 12. Logout Logging

**Test Steps:**
1. While logged in, log out
2. Log back in as admin
3. Check `/admin/activity-logs`

**Expected Result:**
- Logout action logged
- Shows your username, timestamp, IP

## Production Deployment Testing

### After Deployment:

1. **Run Migrations:**
```bash
php artisan migrate --path=database/migrations/2026_12_03_210658_create_activity_logs_table.php
php artisan migrate --path=database/migrations/2026_12_03_213145_add_can_initiate_transactions_to_users_table.php
```

2. **Enable Transaction Initiation for Managers:**
```sql
-- Update specific users
UPDATE users SET can_initiate_transactions = 1 
WHERE email IN ('manager1@example.com', 'manager2@example.com');

-- Or enable for all admins
UPDATE users SET can_initiate_transactions = 1 WHERE admin = 1;
```

3. **Clear All Caches:**
```bash
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan route:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

4. **Test on Production:**
- Repeat all tests from Pre-Deployment section
- Verify timestamps show correct timezone
- Check that existing transactions still display correctly

## Regression Testing

Verify existing features still work:

- [ ] Regular transaction creation (without system users)
- [ ] Transaction editing works
- [ ] Transaction deletion works
- [ ] Employee management works
- [ ] Dashboard loads correctly
- [ ] Reports generate correctly
- [ ] All filters work
- [ ] Search functionality works
- [ ] Pagination works

## Performance Testing

1. **Activity Logs Performance:**
```sql
-- Check number of logs
SELECT COUNT(*) FROM activity_logs;

-- Check index usage
EXPLAIN SELECT * FROM activity_logs WHERE action = 'login';
EXPLAIN SELECT * FROM activity_logs WHERE user_id = 1;
```

2. **Transaction Table Performance:**
- Load transaction page with 1000+ records
- Verify loading time is reasonable (<3 seconds)
- Test filtering and search with large dataset

## Security Testing

1. **Non-Admin Access to Activity Logs:**
   - Log in as non-admin user
   - Try to access `/admin/activity-logs`
   - **Expected:** 403 Forbidden error

2. **Sensitive Data in Logs:**
   - Change a user's password
   - Check activity log entry
   - **Expected:** Password field NOT in logged values

3. **SQL Injection:**
   - Try entering `'; DROP TABLE activity_logs; --` in search fields
   - **Expected:** No effect, properly escaped

## Browser Compatibility

Test on:
- [ ] Chrome/Edge (latest)
- [ ] Firefox (latest)
- [ ] Safari (if applicable)
- [ ] Mobile browsers

## Edge Cases

1. **User with no can_initiate_transactions:**
   - Create user, don't check the box
   - Verify they DON'T appear in transaction dropdown

2. **Deactivated User:**
   - Deactivate a user who has `can_initiate_transactions = 1`
   - Verify they DON'T appear in dropdown (activity = 'Inactive')

3. **Empty Transaction List:**
   - Create new test database
   - Verify empty state displays correctly

4. **Empty Activity Log:**
   - Fresh install
   - Verify activity log page loads with no errors

## Rollback Test (If Needed)

If issues found:

1. **Rollback Migrations:**
```bash
php artisan migrate:rollback --step=2
```

2. **Verify Rollback:**
```sql
-- Check tables removed
SHOW TABLES LIKE 'activity_logs';  -- Should be empty

-- Check column removed
DESCRIBE users;  -- Should NOT have can_initiate_transactions
```

3. **Restore from Backup:**
```bash
mysql -u user -p database < backup.sql
```

## Success Criteria

✅ All migrations run without errors
✅ System users checkbox appears and saves correctly  
✅ Only flagged users appear in transaction dropdowns
✅ Transactions display timestamps (Y-m-d H:i format)
✅ Transactions ordered newest first
✅ Logins are logged
✅ Logouts are logged
✅ Transaction CRUD is logged
✅ Employee CRUD is logged
✅ User CRUD is logged
✅ Activity log filters work
✅ Activity log details modal shows changes
✅ No sensitive data in logs
✅ Admin-only access enforced
✅ User management shows 10 records default
✅ All existing features still work
✅ No PHP errors in logs
✅ No JavaScript console errors

## Final Sign-Off

- [ ] All tests passed
- [ ] No critical issues found
- [ ] Minor issues documented
- [ ] Ready for production use

**Tested By:** ___________________  
**Date:** ___________________  
**Signature:** ___________________
