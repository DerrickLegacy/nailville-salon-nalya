# Deployment Guide - Transaction System Improvements

## Quick Deployment Steps

### 1. Backup Database
```bash
# Always backup before deploying
mysqldump -u your_user -p your_database > backup_$(date +%Y%m%d_%H%M%S).sql
```

### 2. Deploy Code Changes
```bash
# If using Git
git add .
git commit -m "Add system users to transactions, activity logging, and UI improvements"
git push origin main

# Then on production server
git pull origin main
```

### 3. Run Migration on Production
```bash
# SSH into production server
cd /path/to/your/app

# Run the new migration
php artisan migrate --path=database/migrations/2026_12_03_210658_create_activity_logs_table.php

# Or if you prefer to run all pending migrations
php artisan migrate
```

### 4. Clear Caches
```bash
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan route:clear
```

### 5. Optimize for Production
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## Verification Checklist

After deployment, verify these features work:

### ✓ Transaction Forms
1. Go to `/transactions/expense`
2. Click "Add Transaction"
3. Check "Initiated By" dropdown shows both:
   - Employees
   - Managers / System Users (with "(Manager)" label)
4. Create a test transaction with a system user
5. Verify it saves successfully

### ✓ Transaction Listing
1. Go to `/transactions/expense` or `/transactions/income`
2. Verify table shows newest records first
3. Check date column shows time format: `2026-12-03 20:42`

### ✓ User Management
1. Go to `/settings/user-management`
2. Verify table shows 10 records by default
3. Check page length dropdown includes 500 option

### ✓ Activity Logs (Admin Only)
1. Log in as admin user
2. Navigate to `/admin/activity-logs`
3. Create/edit/delete a transaction
4. Refresh activity logs page
5. Verify new log entry appears
6. Click "View Details" to see before/after values
7. Test filters (action type, model type, date range)

## Rollback Plan

If something goes wrong:

### 1. Restore Database Backup
```bash
mysql -u your_user -p your_database < backup_YYYYMMDD_HHMMSS.sql
```

### 2. Revert Code Changes
```bash
# If using Git
git revert HEAD
git push origin main

# Then on production
git pull origin main
```

### 3. Rollback Migration (if needed)
```bash
php artisan migrate:rollback --step=1
```

## Common Issues & Solutions

### Issue: "Table 'activity_logs' doesn't exist"
**Solution:**
```bash
php artisan migrate --path=database/migrations/2026_12_03_210658_create_activity_logs_table.php
```

### Issue: "Class 'LogsActivity' not found"
**Solution:**
```bash
composer dump-autoload
php artisan clear-compiled
```

### Issue: System users not appearing in dropdown
**Solution:**
1. Check users table: `SELECT * FROM users WHERE activity = 'Active'`
2. Verify controller passes `$systemUsers` variable
3. Clear view cache: `php artisan view:clear`

### Issue: Activity logs not recording
**Solution:**
1. Verify `activity_logs` table exists
2. Check Transaction model has `use LogsActivity;` trait
3. Ensure user is authenticated
4. Check application logs: `tail -f storage/logs/laravel.log`

### Issue: Permission denied on /admin/activity-logs
**Solution:**
1. Verify user has `admin = 1` in database:
   ```sql
   UPDATE users SET admin = 1 WHERE email = 'your@email.com';
   ```
2. Clear auth cache

## Environment-Specific Notes

### Local Development
- Migration already run ✓
- All features tested locally
- No special configuration needed

### Staging
```bash
# On staging server
cd /path/to/app
git pull origin main
php artisan migrate --path=database/migrations/2026_12_03_210658_create_activity_logs_table.php
php artisan cache:clear
php artisan config:cache
```

### Production
```bash
# On production server
cd /path/to/app

# 1. Backup first!
mysqldump -u user -p database > backup.sql

# 2. Deploy code
git pull origin main

# 3. Run migration
php artisan migrate --path=database/migrations/2026_12_03_210658_create_activity_logs_table.php

# 4. Clear and cache
php artisan config:clear
php artisan cache:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## Post-Deployment Tasks

### 1. Add Navigation Link for Activity Logs
Add to your admin sidebar navigation:
```html
<a href="{{ route('admin.activity-logs.index') }}" class="nav-link">
    <i class="icon-activity"></i>
    <span>Activity Logs</span>
</a>
```

### 2. Apply Logging to Other Models (Optional)

**Employee Model:**
```php
// In app/Models/Employee.php
use App\Traits\LogsActivity;

class Employee extends Model
{
    use LogsActivity;
    // ... rest of model
}
```

**User Model:**
```php
// In app/Models/User.php
use App\Traits\LogsActivity;

class User extends Authenticatable
{
    use LogsActivity;
    // ... rest of model
}
```

### 3. Set Up Log Archiving (Optional)
Create a command to archive old activity logs:
```bash
php artisan make:command ArchiveActivityLogs
```

## Monitoring

### Check Activity Log Growth
```sql
-- Count total logs
SELECT COUNT(*) as total_logs FROM activity_logs;

-- Count logs by action
SELECT action, COUNT(*) as count 
FROM activity_logs 
GROUP BY action;

-- Recent activity
SELECT * FROM activity_logs 
ORDER BY created_at DESC 
LIMIT 20;
```

### Database Size Monitoring
```sql
SELECT 
    table_name AS 'Table',
    ROUND(((data_length + index_length) / 1024 / 1024), 2) AS 'Size (MB)'
FROM information_schema.TABLES
WHERE table_schema = 'your_database_name'
AND table_name = 'activity_logs';
```

## Support & Troubleshooting

If you encounter issues not covered here:

1. Check application logs: `storage/logs/laravel.log`
2. Enable debug mode temporarily (`.env`): `APP_DEBUG=true`
3. Check error logs on web server
4. Verify database connection and permissions

## Files Changed Summary

### New Files Created:
- `database/migrations/2026_12_03_210658_create_activity_logs_table.php`
- `app/Models/ActivityLog.php`
- `app/Traits/LogsActivity.php`
- `app/Http/Controllers/Admin/ActivityLogController.php`
- `resources/views/pages/admin/activity-logs.blade.php`
- `TRANSACTION_IMPROVEMENTS.md`
- `IMPLEMENTATION_SUMMARY.md`
- `DEPLOYMENT_GUIDE.md` (this file)

### Modified Files:
- `app/Http/Controllers/TransactionController.php`
- `app/Http/Controllers/SettingController.php`
- `app/Models/Transaction.php`
- `resources/views/pages/transactions/transactions-expense.blade.php`
- `resources/views/pages/transactions/transactions-income.blade.php`
- `resources/views/pages/settings/user-management.blade.php`
- `routes/web.php`

## Success Criteria

Deployment is successful when:
- [x] Migration runs without errors
- [x] No PHP errors in logs
- [x] Transaction forms show system users
- [x] Transactions save with system user selection
- [x] Activity logs page loads for admins
- [x] Activity logs record transaction changes
- [x] User management shows 10 records by default
- [x] Transaction dates show time (HH:MM)
- [x] All existing functionality still works

## Next Release Considerations

For future improvements:
1. Add activity log export (CSV/Excel)
2. Add email notifications for critical actions
3. Add activity log retention policy
4. Add more detailed change tracking (field labels)
5. Add user activity dashboard
