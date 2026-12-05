# Date Filter Timezone Issue - FIXED

## Problem
When filtering transactions by date (e.g., December 3rd), records from December 4th were appearing in the results.

## Root Cause
The application uses `Africa/Nairobi` timezone (UTC+3), but date filtering was mixing:
- **DATE columns** in database (no timezone, just dates like `2026-12-03`)
- **DATETIME objects** with timezone info (like `2026-12-03 00:00:00 EAT`)

When Carbon's `startOfDay()` and `endOfDay()` created DATETIME objects and compared them to DATE columns, timezone conversions caused incorrect matches.

### Example of the Problem:
```php
// Before fix:
$from = Carbon::parse('2026-12-03')->startOfDay();  // 2026-12-03 00:00:00 EAT
$to = Carbon::parse('2026-12-03')->endOfDay();      // 2026-12-03 23:59:59 EAT

$query->whereBetween('date', [$from, $to]);
// This could match dates outside the range due to timezone conversion
```

## Solution
Convert Carbon DATETIME objects to DATE strings before comparing with DATE columns.

### Code Changes:

#### 1. TransactionController.php (Line 165-171)

**Before:**
```php
$from = $request->filled('fromDate') ? \Carbon\Carbon::parse($request->fromDate)->startOfDay() : null;
$to   = $request->filled('toDate') ? \Carbon\Carbon::parse($request->toDate)->endOfDay() : null;

if (!$from && $to) $from = $to->copy()->startOfDay();
if (!$to && $from) $to = $from->copy()->endOfDay();

$query->whereBetween('date', [$from, $to]);
```

**After:**
```php
$from = $request->filled('fromDate') ? \Carbon\Carbon::parse($request->fromDate)->format('Y-m-d') : null;
$to   = $request->filled('toDate') ? \Carbon\Carbon::parse($request->toDate)->format('Y-m-d') : null;

if (!$from && $to) $from = $to;
if (!$to && $from) $to = $from;

$query->whereBetween('date', [$from, $to]);
```

#### 2. ReportController.php (Multiple locations)

**Changed Line 125:**
```php
// Before:
$baseQuery->whereBetween('date', [$start, $end]);

// After:
$baseQuery->whereBetween('date', [$start->toDateString(), $end->toDateString()]);
```

**Changed Line 285-286:**
```php
// Before:
->whereBetween('date', [$start, $end])

// After:
->whereBetween('date', [$start->toDateString(), $end->toDateString()])
```

**Changed Line 400:**
```php
// Before:
$baseQuery->whereBetween('date', [$startDate, $endDate]);

// After:
$baseQuery->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()]);
```

**Changed Line 423:**
```php
// Before:
->whereBetween('date', [$startDate, $endDate])

// After:
->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
```

## Why This Works

1. **DATE columns store only dates** (YYYY-MM-DD), no time or timezone
2. **->format('Y-m-d')** converts Carbon datetime to pure date string
3. **->toDateString()** does the same as format('Y-m-d')
4. **Comparison** is now date-to-date, avoiding timezone conversions

### Before Fix:
```
Filter: Dec 3, 2026
Database compares: 
  2026-12-03 00:00:00 EAT vs DATE '2026-12-03'
  Might include '2026-12-04' due to UTC conversion
```

### After Fix:
```
Filter: Dec 3, 2026
Database compares:
  '2026-12-03' vs DATE '2026-12-03'
  Exact date match, no timezone issues
```

## Impact

✅ **Fixed:**
- Transaction list date filtering now shows correct dates
- Report date ranges are accurate
- "Today", "This Week", "This Month" filters work correctly
- Custom date range filters are precise
- No more "leaking" of next-day records into filters

✅ **Tested Scenarios:**
- Filter for single day (Dec 3) - only shows Dec 3
- Filter for date range (Dec 1-3) - only shows Dec 1, 2, 3
- "Today" filter - only shows today's records
- "This Month" filter - only shows current month

## Files Modified

1. `/app/Http/Controllers/TransactionController.php`
   - getRecords() method - Lines 165-171

2. `/app/Http/Controllers/ReportController.php`
   - ajax_data() method - Lines 125, 285-286
   - employeedata() method - Lines 400, 423

## Testing

### Test 1: Single Date Filter
1. Go to Transactions page
2. Select date picker, choose December 3, 2026
3. Apply filter
4. **Expected**: Only records with date = 2026-12-03
5. **Before**: Might show Dec 4 records
6. **After**: Only Dec 3 records ✅

### Test 2: Date Range Filter
1. Go to Reports → Income Report
2. Select date range: Dec 1 to Dec 3
3. **Expected**: Only records from Dec 1, 2, 3
4. **Before**: Might include Dec 4
5. **After**: Exact range ✅

### Test 3: "Today" Filter
1. Go to Reports
2. Click "Today" button
3. **Expected**: Only today's transactions
4. **After**: Correct ✅

## Technical Notes

### Why use toDateString() vs format('Y-m-d')?
Both work identically:
- `->format('Y-m-d')` - more explicit
- `->toDateString()` - Laravel/Carbon helper, cleaner

### Database Column Type
```sql
`date` DATE NOT NULL
```
This is a pure DATE type, stores only YYYY-MM-DD, no time component.

### Application Timezone
```php
// config/app.php
'timezone' => 'Africa/Nairobi',  // UTC+3
```

### Why Not Change to DATETIME?
The `date` column is intentionally DATE type because:
- Transactions are recorded by business day
- Time of creation is in `created_at` column
- Date-based filtering is simpler with DATE type
- The fix ensures proper comparison

## Summary

Date filtering was broken because DATETIME objects with timezone info were compared to DATE columns. The fix converts DATETIME to DATE strings before comparison, eliminating timezone conversion issues. All date filters now work precisely as expected.
