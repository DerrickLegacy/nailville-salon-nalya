# Transaction System Improvements Implementation Plan

## Overview
This document outlines the improvements needed for the transaction system based on the following requirements:

## Requirements Summary

### 1. **System Users in Transaction Forms**
- Currently, only employees from `employees` table appear in "Initiated By" dropdown
- Need to include system users from `users` table
- This allows managers/admins to record expenses on behalf of themselves

### 2. **Configurable Expense Types**
- Some expense types are hardcoded in the views
- Need a database-driven approach using the `services` table with `trans_type = 'expense'`
- Already partially implemented but needs to be consistent

### 3. **Display created_at Instead of date Column**
- Show full timestamp (2026-12-03 20:42) instead of just date
- This provides better audit trail with hours and minutes

### 4. **Change Default Page Length**
- User management table: Change from 25 to 10 records per page
- Allow up to 500 records per page

### 5. **Activity Tracking System**
- Track all critical operations: edits, deletions, updates
- Special admin page to view audit logs
- Help track untrustworthy employees and data integrity

### 6. **Order by created_at DESC**
- Both income and expense tables should show newest records first

## Database Schema Analysis

### Current Structure:
- `transactions` table has both `date` and `created_at` fields
- `employee_id` references `employees` table (nullable)
- `recorded_by` references `users` table (required)
- `service_description` stores service info

### Proposed Changes:

#### 1. Create Activity Log Table
```sql
CREATE TABLE `activity_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(100) NOT NULL COMMENT 'create, update, delete, restore',
  `model_type` varchar(100) NOT NULL COMMENT 'Transaction, Employee, etc',
  `model_id` bigint(20) unsigned DEFAULT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `activity_logs_user_id_foreign` (`user_id`),
  KEY `activity_logs_model_type_model_id_index` (`model_type`, `model_id`),
  KEY `activity_logs_action_index` (`action`),
  CONSTRAINT `activity_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
```

## Implementation Steps

### Phase 1: System Users in Transaction Forms
1. Modify `TransactionController@index` to include system users
2. Update transaction form views to show both employees and system users
3. Update validation to allow either employee_id or user_id

### Phase 2: Activity Logging
1. Create migration for `activity_logs` table
2. Create `ActivityLog` model
3. Create trait `LogsActivity` for automatic logging
4. Apply trait to `Transaction`, `Employee`, `User` models
5. Create `ActivityLogController` for admin interface
6. Create view for activity log display

### Phase 3: UI Improvements
1. Change transaction tables to show `created_at` instead of `date`
2. Order all transaction queries by `created_at DESC`
3. Update user management DataTable default to 10 records, max 500

### Phase 4: Testing & Deployment
1. Test all CRUD operations with activity logging
2. Verify system users appear in dropdowns
3. Confirm date/time display is correct
4. Test activity log admin interface

## Files to Modify

### Controllers:
- `app/Http/Controllers/TransactionController.php`
- `app/Http/Controllers/SettingController.php`
- Create: `app/Http/Controllers/Admin/ActivityLogController.php`

### Models:
- `app/Models/Transaction.php`
- `app/Models/Employee.php`
- `app/Models/User.php`
- Create: `app/Models/ActivityLog.php`
- Create: `app/Traits/LogsActivity.php`

### Views:
- `resources/views/pages/transactions/transactions-expense.blade.php`
- `resources/views/pages/transactions/transactions-income.blade.php`
- `resources/views/pages/transactions/edit.blade.php`
- `resources/views/pages/settings/user-management.blade.php`
- Create: `resources/views/pages/admin/activity-logs.blade.php`

### Migrations:
- Create: `database/migrations/YYYY_MM_DD_create_activity_logs_table.php`

### Routes:
- Add activity log routes in `routes/web.php`

## Security Considerations
- Activity logs should only be viewable by admins
- Activity logs should be immutable (no edit/delete)
- Sensitive data (passwords) should not be logged
- IP addresses and user agents help with security auditing
