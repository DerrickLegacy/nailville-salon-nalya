# Manager/System User Transaction Initiation Fix

**Date:** 2026-12-06  
**Status:** ✅ COMPLETE

## Problem Statement

When creating a transaction and selecting a manager (system user) from the "Initiated By" dropdown, the system was incorrectly storing the currently logged-in user instead of the selected manager.

**Root Cause:** The transactions table had no dedicated field to store which manager initiated a transaction. The system was confusing:
- `employee_id` → stores employee who initiated (from employees table)
- `recorded_by` → stores who is currently logged in creating the record
- **MISSING:** field to store which manager/system user initiated the transaction

## Solution Overview

Added a new `initiated_by_user_id` column to the transactions table to properly track when a manager/system user initiates a transaction.

## Database Changes

### New Column: `initiated_by_user_id`

```sql
ALTER TABLE `transactions` 
ADD COLUMN `initiated_by_user_id` BIGINT UNSIGNED NULL AFTER `employee_id`;

ALTER TABLE `transactions`
ADD CONSTRAINT `transactions_initiated_by_user_id_foreign` 
FOREIGN KEY (`initiated_by_user_id`) 
REFERENCES `users`(`id`) 
ON DELETE SET NULL;
```

### Column Usage Explanation

| Column | Purpose | Example |
|--------|---------|---------|
| `employee_id` | Stores employee ID when an EMPLOYEE initiates the transaction | Employee John does service → `employee_id = John's ID` |
| `initiated_by_user_id` | Stores user ID when a MANAGER initiates the transaction | Manager Rachel initiates expense → `initiated_by_user_id = Rachel's user ID` |
| `recorded_by` | Stores the currently logged-in user who created the record | Receptionist Sarah creates record → `recorded_by = Sarah's user ID` |

## Files Modified

### 1. Database Migration
**File:** `database/migrations/2026_12_06_000001_add_initiated_by_user_id_to_transactions_table.php`
- Created migration to add `initiated_by_user_id` column
- Added foreign key constraint to `users` table

### 2. SQL Script (for phpMyAdmin)
**File:** `ADD_INITIATED_BY_USER_ID.sql`
- Direct SQL commands to run in phpMyAdmin
- Includes verification queries and rollback instructions

### 3. Transaction Model
**File:** `app/Models/Transaction.php`

**Changes:**
- Added `initiated_by_user_id` to `$fillable` array
- Added new relationship:
  ```php
  public function initiatedByUser()
  {
      return $this->belongsTo(User::class, 'initiated_by_user_id', 'id');
  }
  ```

### 4. Transaction Controller
**File:** `app/Http/Controllers/TransactionController.php`

**Changes in `getRecords()` method:**
- Added eager loading: `'initiatedByUser:id,name'`
- Added to response data: `'initiated_by_user_id'` and `'initiatedByUser'`

**Changes in `store()` method:**
- Enhanced employee_id handling to properly detect and extract manager user IDs
- When `employee_id` is `"user_123"` format:
  - Extract user ID: `123`
  - Set `initiated_by_user_id = 123`
  - Set `employee_id = null`
- When `employee_id` is a regular ID (employee):
  - Set `employee_id = ID`
  - Set `initiated_by_user_id = null`

**Changes in `update()` method:**
- Same logic as `store()` for handling employee_id vs manager selection

### 5. Frontend Views
**Files:** 
- `resources/views/pages/transactions/transactions-expense.blade.php`
- `resources/views/pages/transactions/transactions-income.blade.php`

**Changes in DataTable render function:**
```javascript
render: function(data) {
    // Priority: Check for manager (initiatedByUser) first, then employee, then recordedBy
    if (data.initiatedByUser && data.initiatedByUser.name) {
        return data.initiatedByUser.name + " (Manager)";
    } else if (data.employee && data.employee.first_name && data.employee.last_name) {
        return data.employee.first_name + " " + data.employee.last_name;
    } else if (data.recordedBy && data.recordedBy.name) {
        return data.recordedBy.name;
    }
    return defaultText;
}
```

## Implementation Steps

### Step 1: Run SQL Script to Add Column
```sql
-- Run in phpMyAdmin
source ADD_INITIATED_BY_USER_ID.sql;
```

OR run the Laravel migration:
```bash
php artisan migrate
```

### Step 2: Verify Column Added
```sql
SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_KEY
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_NAME = 'transactions' 
AND COLUMN_NAME = 'initiated_by_user_id';
```

Expected result:
```
COLUMN_NAME              COLUMN_TYPE       IS_NULLABLE  COLUMN_KEY
initiated_by_user_id     bigint unsigned   YES          MUL
```

### Step 3: Backfill Existing Records
Run the backfill script to update existing transactions:
```sql
-- Run in phpMyAdmin
source BACKFILL_MANAGER_INITIATED_TRANSACTIONS.sql;
```

This will:
- Preview records that will be updated
- Update transactions where `employee_id IS NULL` and `recorded_by` is a manager
- Set `initiated_by_user_id = recorded_by` for those records
- Verify the updates

**What this fixes:**
- Existing transactions created by managers (like Namulema Racheal) will now show the manager's name instead of "-"
- Future transactions will work correctly with the new code

### Step 4: Clear Laravel Cache
```bash
php artisan config:clear
php artisan cache:clear
php artisan view:clear
```

### Step 5: Test

1. **Login** as any user
2. **Go to** Transactions → Create Expense
3. **Select** a manager from "Initiated By (On Behalf of)" dropdown under "Managers / System Users"
4. **Fill** other fields and submit
5. **Verify** in transaction table: "RECORDED BY" column shows the manager's name with "(Manager)" suffix
6. **Check database:**
   ```sql
   SELECT id, employee_id, initiated_by_user_id, recorded_by, customer_name, amount
   FROM transactions 
   ORDER BY id DESC 
   LIMIT 5;
   ```

## Example Scenarios

### Scenario 1: Employee Initiates Transaction
**Form Selection:** Initiated By → "John Doe" (from Employees)

**Database Result:**
```
employee_id: John's employee ID (e.g., "EMP001")
initiated_by_user_id: NULL
recorded_by: Currently logged-in user ID (e.g., 1)
```

**Display:** "John Doe"

### Scenario 2: Manager Initiates Transaction
**Form Selection:** Initiated By → "Namulema Racheal (Manager)" (from Managers / System Users)

**Database Result:**
```
employee_id: NULL
initiated_by_user_id: Racheal's user ID (e.g., 5)
recorded_by: Currently logged-in user ID (e.g., 1)
```

**Display:** "Namulema Racheal (Manager)"

### Scenario 3: Walkin Client (No Initiation)
**Form Selection:** Initiated By → Not selected or "Walkin Client"

**Database Result:**
```
employee_id: NULL
initiated_by_user_id: NULL
recorded_by: Currently logged-in user ID (e.g., 1)
```

**Display:** "Walkin Client" (for Income) or "-" (for Expense)

## Rollback Instructions

If you need to revert these changes:

```sql
-- Remove foreign key
ALTER TABLE `transactions` 
DROP FOREIGN KEY `transactions_initiated_by_user_id_foreign`;

-- Remove column
ALTER TABLE `transactions` 
DROP COLUMN `initiated_by_user_id`;
```

Then revert code changes in:
- `app/Models/Transaction.php`
- `app/Http/Controllers/TransactionController.php`
- Both transaction view files

## Completion Status

✅ Database column added with foreign key  
✅ Transaction model updated with relationship  
✅ Controller updated to handle manager selection  
✅ Frontend views updated to display correctly  
✅ SQL script created for direct database execution  
✅ Documentation complete  

---
**Note:** This fix separates the concerns of "who initiated" (employee or manager) from "who recorded" (logged-in user creating the record), providing accurate tracking for accountability and reporting.
