-- =====================================================
-- CHANGE DATE COLUMN FROM DATE TO DATETIME
-- =====================================================
-- Purpose: Change the 'date' column to store datetime instead of just date
--          This allows storing time along with the date
-- Date: 2026-12-06
-- =====================================================

-- =====================================================
-- STEP 1: CHECK CURRENT COLUMN TYPE
-- =====================================================

SELECT 
    COLUMN_NAME, 
    DATA_TYPE, 
    IS_NULLABLE, 
    COLUMN_DEFAULT,
    COLUMN_TYPE
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_NAME = 'transactions' 
AND COLUMN_NAME = 'date';

-- Expected current result: DATA_TYPE = 'date'

-- =====================================================
-- STEP 2: BACKUP EXISTING DATA (OPTIONAL BUT RECOMMENDED)
-- =====================================================

-- Count records before change
SELECT COUNT(*) as total_records FROM transactions;

-- Sample of current date values
SELECT id, date, created_at, updated_at 
FROM transactions 
ORDER BY id DESC 
LIMIT 10;

-- =====================================================
-- STEP 3: MODIFY COLUMN TO DATETIME
-- =====================================================

ALTER TABLE `transactions` 
MODIFY COLUMN `date` DATETIME NULL;

-- =====================================================
-- STEP 4: VERIFY THE CHANGE
-- =====================================================

SELECT 
    COLUMN_NAME, 
    DATA_TYPE, 
    IS_NULLABLE, 
    COLUMN_DEFAULT,
    COLUMN_TYPE
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_NAME = 'transactions' 
AND COLUMN_NAME = 'date';

-- Expected new result: DATA_TYPE = 'datetime'

-- Check that existing data is preserved
SELECT id, date, created_at, updated_at 
FROM transactions 
ORDER BY id DESC 
LIMIT 10;

-- =====================================================
-- STEP 5: UPDATE EXISTING RECORDS (OPTIONAL)
-- =====================================================
-- If you want to populate time for existing records
-- that only have date (time will be 00:00:00)
-- =====================================================

-- Check records where time is 00:00:00
SELECT 
    COUNT(*) as records_with_midnight,
    MIN(date) as earliest,
    MAX(date) as latest
FROM transactions 
WHERE TIME(date) = '00:00:00';

-- OPTION A: Set time to created_at time for existing records
-- (Uncomment to run - this will update date to match created_at timestamp)
/*
UPDATE transactions 
SET date = created_at 
WHERE TIME(date) = '00:00:00' 
  AND created_at IS NOT NULL;
*/

-- OPTION B: Keep existing dates as-is (they'll show 00:00:00 for time)
-- Do nothing - new records will have proper datetime

-- =====================================================
-- STEP 6: VERIFY ORDERING BY ID
-- =====================================================

-- Check that ordering by id DESC gives newest records first
SELECT 
    id,
    transaction_id,
    date,
    created_at,
    amount,
    transaction_type
FROM transactions 
ORDER BY id DESC 
LIMIT 20;

-- =====================================================
-- NOTES
-- =====================================================
-- 1. The 'date' column now stores DATETIME format: 'YYYY-MM-DD HH:MM:SS'
-- 2. New transactions will store date with time (hour and minute)
-- 3. Existing records keep their date values (time will be 00:00:00)
-- 4. The 'created_at' column remains unchanged and should NEVER be updated
-- 5. We now order by 'id DESC' instead of 'created_at DESC' for newest first
-- 6. Filtering still works with date ranges on the 'date' column
--
-- IMPORTANT: created_at vs date
-- - created_at: When the record was first created in the database (NEVER changes)
-- - date: The business date/time of the transaction (can be edited, includes time now)
-- - updated_at: Last time the record was modified
-- =====================================================

-- =====================================================
-- ROLLBACK (if needed)
-- =====================================================
-- To revert back to DATE type:
-- ALTER TABLE `transactions` MODIFY COLUMN `date` DATE NULL;
-- Note: This will truncate time information!
-- =====================================================
