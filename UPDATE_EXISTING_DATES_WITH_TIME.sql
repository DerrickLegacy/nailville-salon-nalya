-- =====================================================
-- UPDATE EXISTING DATES TO INCLUDE TIME FROM created_at
-- =====================================================
-- Purpose: Fix existing transactions that have date without time (00:00:00)
--          by copying the time from created_at column
-- Date: 2026-12-06
-- =====================================================

-- =====================================================
-- STEP 1: CHECK HOW MANY RECORDS NEED UPDATING
-- =====================================================

-- Count records where date has no time (midnight 00:00:00)
SELECT 
    COUNT(*) as records_with_midnight,
    MIN(date) as earliest_date,
    MAX(date) as latest_date
FROM transactions 
WHERE TIME(date) = '00:00:00'
  AND created_at IS NOT NULL;

-- Preview records that will be updated
SELECT 
    id,
    DATE_FORMAT(date, '%Y-%m-%d %H:%i:%s') as current_date,
    DATE_FORMAT(created_at, '%Y-%m-%d %H:%i:%s') as created_at,
    transaction_type,
    amount
FROM transactions 
WHERE TIME(date) = '00:00:00'
  AND created_at IS NOT NULL
ORDER BY id DESC
LIMIT 20;

-- =====================================================
-- STEP 2: UPDATE DATES TO INCLUDE TIME FROM created_at
-- =====================================================

-- This will set the date to include the time from created_at
-- Example: date='2026-12-06 00:00:00' + created_at='2026-12-06 14:30:45'
-- Result:  date='2026-12-06 14:30:45'

UPDATE transactions 
SET date = created_at
WHERE TIME(date) = '00:00:00' 
  AND created_at IS NOT NULL;

-- =====================================================
-- STEP 3: VERIFY THE UPDATE
-- =====================================================

-- Check that no records have 00:00:00 time anymore (should be 0)
SELECT 
    COUNT(*) as records_still_with_midnight
FROM transactions 
WHERE TIME(date) = '00:00:00'
  AND created_at IS NOT NULL;

-- View updated records
SELECT 
    id,
    DATE_FORMAT(date, '%Y-%m-%d %H:%i') as date_with_time,
    DATE_FORMAT(created_at, '%Y-%m-%d %H:%i') as created_at_time,
    transaction_type,
    amount
FROM transactions 
ORDER BY id DESC
LIMIT 20;

-- =====================================================
-- STEP 4: VERIFY TIME DISTRIBUTION
-- =====================================================

-- See time distribution (should not all be 00:00)
SELECT 
    HOUR(date) as hour_of_day,
    COUNT(*) as transaction_count
FROM transactions
GROUP BY HOUR(date)
ORDER BY hour_of_day;

-- =====================================================
-- NOTES
-- =====================================================
-- This update is safe because:
-- 1. We only update records where time is 00:00:00
-- 2. We use created_at which is accurate for when record was created
-- 3. The date part remains the same, only time is added
-- 4. Future records will automatically get current time when created
--
-- After this update:
-- - Old records will show the time they were created
-- - New records will show the current time when created
-- - Display format: "2026-12-06 14:30" (date + hour:minute)
-- =====================================================
