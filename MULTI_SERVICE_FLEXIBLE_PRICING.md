# Multi-Service Transactions - Flexible Pricing Implementation

**Date:** December 3, 2026  
**Update:** Simplified UI with editable prices per user request

---

## 🎯 User Request

> "Can I have something simple like small inputs and also the prices are not fixed - the system can say 15000 but user inputs 2500 so price is not fixed"

## ✅ What's Been Implemented

### New UI: Dynamic Service Rows with Editable Prices

Instead of checkboxes with fixed prices, the system now uses a **dynamic row-based approach** where:

1. **Each row = One service + One editable price field**
2. **Users can override any price** (default suggested, but fully editable)
3. **Add/Remove rows dynamically** (+ Add Service button)
4. **Clean, simple layout** like the reference image provided

---

## 📸 UI Layout

```
┌────────────────────────────────────────────────────────────┐
│ Services *                                                  │
├────────────────────────────────────────────────────────────┤
│                                                             │
│  [Select Service ▼] ────────────────────── [Price: 15000]  │
│                                                             │
│  [Select Service ▼] ────────────────────── [Price: 25000] ✕│
│                                                             │
│  [Select Service ▼] ────────────────────── [Price: 35000] ✕│
│                                                             │
│  + Add Service                                              │
│                                                             │
│  Total Services: 3    Total Amount: UGX 75,000             │
└────────────────────────────────────────────────────────────┘
```

**Key Features:**
- Dropdown for service selection
- Text input for price (auto-fills default, fully editable)
- Remove button (X) appears when 2+ rows
- Running total at bottom

---

## 🔧 How It Works

### User Flow

1. **Select a service** from dropdown
2. **Price auto-fills** with default (e.g., 15,000)
3. **User can change price** (e.g., to 2,500)
4. **Click "+ Add Service"** for more
5. **Total calculates automatically**
6. **Submit** - all services saved with custom prices

### Technical Flow

**Frontend:**
```javascript
// When service selected
$('.service-select').on('change', function() {
    let defaultPrice = $(this).find(':selected').data('price');
    let priceInput = $(this).closest('.service-row').find('.service-price');
    
    // Auto-fill but allow override
    if (defaultPrice && !priceInput.val()) {
        priceInput.val(defaultPrice);
    }
    
    calculateTotal();
});

// When price changed manually
$('.service-price').on('input', function() {
    calculateTotal(); // Recalculate total
});
```

**Backend:**
```php
// Store method
$validated = $request->validate([
    'service_ids' => 'required|array|min:1',
    'service_prices' => 'required|array|min:1', // User-entered prices
    // ...
]);

// Calculate total from actual prices entered
$totalAmount = array_sum($validated['service_prices']);

// Save each service with user's price
foreach ($validated['service_ids'] as $index => $serviceId) {
    $price = $validated['service_prices'][$index];
    $transaction->services()->attach($serviceId, [
        'price_at_time' => $price, // User's price, not default
    ]);
}
```

---

## 📋 Form Data Structure

### Before (Checkboxes with fixed prices)
```html
<input type="checkbox" name="service_ids[]" value="3" data-price="15000">
<input type="checkbox" name="service_ids[]" value="7" data-price="25000">
```

Submitted:
```
service_ids: [3, 7]
amount: 40000 (auto-calculated from defaults)
```

### After (Rows with editable prices)
```html
<select name="service_ids[]">
    <option value="3" data-price="15000">Haircut</option>
</select>
<input type="number" name="service_prices[]" value="2500">

<select name="service_ids[]">
    <option value="7" data-price="25000">Massage</option>
</select>
<input type="number" name="service_prices[]" value="20000">
```

Submitted:
```
service_ids: [3, 7]
service_prices: [2500, 20000]  // User's custom prices
amount: 22500 (calculated from custom prices)
```

---

## 💾 Database Storage

Each service stored with the **user-entered price**, not the default:

```sql
INSERT INTO transaction_services 
(transaction_id, service_id, quantity, price_at_time)
VALUES
(123, 3, 1, 2500),   -- User entered 2500 (default was 15000)
(123, 7, 1, 20000);  -- User entered 20000 (default was 25000)
```

**Benefits:**
- Full audit trail of actual prices charged
- Can differ from service's default price
- Historical accuracy maintained

---

## 🎨 UI Components

### Service Row Structure

```html
<div class="service-row flex items-center gap-2">
    <!-- Service Dropdown (flex-1 = takes remaining space) -->
    <select name="service_ids[]" class="service-select flex-1 px-2 py-1.5 text-sm ...">
        <option value="">Select Service</option>
        <option value="3" data-price="15000">Haircut</option>
        <option value="7" data-price="25000">Massage</option>
    </select>
    
    <!-- Price Input (w-32 = fixed 8rem width) -->
    <input type="number" 
           name="service_prices[]" 
           placeholder="Price" 
           class="service-price w-32 px-2 py-1.5 text-sm ..."
           step="0.01" 
           min="0">
    
    <!-- Remove Button (shows when 2+ rows) -->
    <button type="button" class="remove-service-btn px-2 py-1.5 ...">
        <svg class="w-5 h-5"><!-- X icon --></svg>
    </button>
</div>
```

### Add Service Button

```html
<button type="button" id="add-service-btn" class="mt-2 px-3 py-1.5 text-sm ...">
    + Add Service
</button>
```

### Total Display

```html
<div class="mt-3 p-2 bg-blue-50 rounded ...">
    Total Services: <strong>3</strong>
    Total Amount: <strong>UGX 75,000</strong>
</div>
```

---

## 🔄 Salary Expense Handling

**Special Logic for Expense Form:**

If user selects a service with "salary" in the name:
- Auto-fills employee's actual salary
- Updates when employee changes
- User can still override if needed

```javascript
// Detect salary service
if (serviceName.toLowerCase().includes('salary')) {
    let employeeSalary = $('select[name="employee_id"]').find(':selected').data('salary');
    priceInput.val(employeeSalary); // Auto-fill salary
}

// Update when employee changes
$('select[name="employee_id"]').on('change', function() {
    // Update all salary service rows
    $('.service-row').each(function() {
        if (/* is salary service */) {
            $(this).find('.service-price').val(newSalary);
        }
    });
});
```

---

## 📊 Real-World Examples

### Example 1: Standard Pricing

**Service:** Haircut (default 15,000)  
**User enters:** 15,000 ✓  
**Result:** Uses default

### Example 2: Discounted Price

**Service:** Haircut (default 15,000)  
**User enters:** 10,000 ✓  
**Result:** Customer gets discount, 10,000 saved

### Example 3: Premium Price

**Service:** Hair Treatment (default 50,000)  
**User enters:** 65,000 ✓  
**Result:** Premium product used, 65,000 saved

### Example 4: Multiple Services Mixed

```
Service 1: Haircut     - Default: 15,000 → User: 12,000
Service 2: Manicure    - Default: 10,000 → User: 10,000
Service 3: Pedicure    - Default: 10,000 → User:  8,000
────────────────────────────────────────────────────────
Total:                                     UGX 30,000
```

### Example 5: Salary Expense

```
Service: Staff Salaries - Default: 0 → Auto-fills: 450,000 (from employee)
Employee: Alice (salary 450,000)
────────────────────────────────────────────────────────
Total:                                     UGX 450,000
```

---

## ✨ Key Improvements

### Before (Checkbox System)
❌ Fixed prices only  
❌ No flexibility for discounts/premiums  
❌ Clunky UI with lots of checkboxes  
❌ Total calculated from defaults

### After (Row System)
✅ **Flexible pricing** - enter any amount  
✅ **Discounts supported** - user can reduce price  
✅ **Premium pricing** - user can increase price  
✅ **Clean UI** - simple rows like POS system  
✅ **Total from actuals** - shows what will be charged  
✅ **Dynamic** - add/remove rows as needed

---

## 🧪 Testing Instructions

### Test 1: Default Price
1. Select "Haircut" service
2. See price auto-fill to 15,000
3. Don't change it
4. Submit
5. ✅ Verify 15,000 saved in `price_at_time`

### Test 2: Custom Price (Lower)
1. Select "Haircut" service
2. See 15,000 auto-filled
3. Change to 2,500
4. Submit
5. ✅ Verify 2,500 saved (not 15,000)

### Test 3: Custom Price (Higher)
1. Select "Hair Treatment"
2. See 50,000 auto-filled
3. Change to 75,000
4. Submit
5. ✅ Verify 75,000 saved

### Test 4: Multiple Services
1. Select 3 services
2. Change prices: 10,000 / 15,000 / 20,000
3. See total: 45,000
4. Submit
5. ✅ Verify 3 rows in `transaction_services` with correct prices

### Test 5: Add/Remove Rows
1. Start with 1 row
2. Click "+ Add Service" → 2 rows
3. Click "+ Add Service" → 3 rows
4. Click "X" on middle row → 2 rows
5. ✅ Verify remove buttons show/hide correctly

### Test 6: Salary Expense
1. Select "Staff Salaries" service
2. Select employee (e.g., Alice - 450,000 salary)
3. See price auto-fill to 450,000
4. Change employee to Bob (500,000 salary)
5. ✅ See price update to 500,000

---

## 🗄️ Database Schema (No Changes)

Same as before - just the values are user-entered:

```sql
CREATE TABLE transaction_services (
  id BIGINT PRIMARY KEY,
  transaction_id BIGINT,
  service_id INT,
  quantity INT DEFAULT 1,
  price_at_time DECIMAL(12,2), -- Now stores user's price, not default
  created_at TIMESTAMP
);
```

**Example Data:**

```sql
-- Transaction #123: Haircut + Massage with custom prices
INSERT INTO transaction_services VALUES
(1, 123, 3, 1, 2500.00, '2026-12-03 20:42'),  -- Haircut: user price (default was 15000)
(2, 123, 7, 1, 20000.00, '2026-12-03 20:42'); -- Massage: user price (default was 25000)

-- Transaction #456: Same services, different prices (different customer)
INSERT INTO transaction_services VALUES
(3, 456, 3, 1, 15000.00, '2026-12-03 21:15'), -- Haircut: full price
(4, 456, 7, 1, 25000.00, '2026-12-03 21:15'); -- Massage: full price
```

**Key Point:** Same services, different prices per transaction ✅

---

## 🎯 Business Use Cases

### Use Case 1: Student Discount
- Service: Haircut (default 15,000)
- Customer: Student
- Price entered: 12,000
- **Result:** 20% discount applied, accurately tracked

### Use Case 2: Promotional Price
- Service: Manicure + Pedicure (default 20,000 each)
- Customer: During promo period
- Prices entered: 15,000 each
- **Result:** Promo pricing recorded

### Use Case 3: Premium Products
- Service: Hair Treatment (default 50,000)
- Customer: Requests premium product
- Price entered: 70,000
- **Result:** Premium charge tracked

### Use Case 4: Partial Services
- Service: Full Makeup (default 40,000)
- Customer: Only wants basic
- Price entered: 25,000
- **Result:** Partial service charge

### Use Case 5: Negotiated Price
- Service: Bridal Package (default 500,000)
- Customer: Regular client, negotiates
- Price entered: 450,000
- **Result:** Special pricing honored

---

## 📈 Reporting Benefits

### Price Analysis
```sql
-- Compare default vs actual prices
SELECT 
    s.name,
    s.price AS default_price,
    AVG(ts.price_at_time) AS avg_actual_price,
    s.price - AVG(ts.price_at_time) AS avg_discount
FROM transaction_services ts
JOIN services s ON ts.service_id = s.id
GROUP BY s.id;
```

**Output:**
```
Service        Default  Actual Avg  Avg Discount
─────────────────────────────────────────────────
Haircut        15,000   13,500      1,500 (10%)
Hair Treatment 50,000   52,000     -2,000 (4% premium)
Manicure       10,000    9,500        500 (5%)
```

**Insights:**
- Haircut frequently discounted
- Hair Treatment often premium
- Manicure slight discount

---

## 🔧 Technical Details

### Form Arrays in PHP

```php
// Submitted data structure
[
    'service_ids' => [3, 7, 12],
    'service_prices' => [2500, 20000, 35000]
]

// Loop through paired arrays
foreach ($request->service_ids as $index => $serviceId) {
    $price = $request->service_prices[$index];
    
    // Save with user's price
    $transaction->services()->attach($serviceId, [
        'price_at_time' => $price
    ]);
}
```

### JavaScript Validation

```javascript
// Ensure service and price both provided
$('.service-row').each(function() {
    let serviceId = $(this).find('.service-select').val();
    let price = $(this).find('.service-price').val();
    
    if (serviceId && !price) {
        alert('Please enter price for ' + serviceName);
        return false;
    }
});
```

---

## 🚀 Deployment Notes

**Files Changed:**
1. `resources/views/pages/transactions/transactions-income.blade.php` - New UI + JS
2. `resources/views/pages/transactions/transactions-expense.blade.php` - New UI + JS  
3. `app/Http/Controllers/TransactionController.php` - Updated store() and update()

**No Database Changes** - same schema, just stores user prices

**Backward Compatible** - old transactions still work

**Testing Required:**
- Create transactions with default prices
- Create transactions with custom prices
- Create transactions mixing both
- Verify totals calculate correctly
- Check database stores user prices

---

## 🎓 User Training

### Quick Guide for Staff

**Creating a Transaction:**

1. Click "Add Transaction"
2. For each service:
   - Select service from dropdown
   - Price appears automatically
   - **Change price if different** (discount, premium, etc.)
3. Click "+ Add Service" for more
4. Check total at bottom
5. Fill other fields (customer, payment)
6. Submit

**Tips:**
- Price is editable - just click and type
- Total updates automatically
- Can add unlimited services
- Remove unwanted rows with "X" button

---

## 📞 Support & Troubleshooting

### Issue: Total not updating
**Solution:** Check browser console for JS errors

### Issue: Prices not saving
**Solution:** Ensure both service AND price filled per row

### Issue: Remove button missing
**Solution:** Remove button only shows when 2+ rows exist

### Issue: Salary not auto-filling
**Solution:** Ensure employee selected first, then select salary service

---

## ✅ Summary

**What Changed:**
- Checkboxes → Dynamic service rows
- Fixed prices → Editable price inputs
- Single total → Live-calculated total
- Limited services → Unlimited via "+ Add Service"

**What Stayed Same:**
- Database schema (no migration needed)
- Backend relationships
- Table display logic
- Backward compatibility

**User Benefits:**
- Full pricing flexibility
- Discounts supported
- Premium charges possible
- Simpler, cleaner UI
- Matches POS-style expectations

**Business Benefits:**
- Accurate price tracking
- Discount/premium analytics
- Promotional pricing support
- Negotiated price recording
- Real-world pricing reflected

---

**Status:** ✅ Implemented and Ready for Testing  
**Risk Level:** Low (backward compatible)  
**Deployment:** No migration required  
**Next Steps:** User acceptance testing

**Implemented By:** AI Development Assistant  
**Date:** December 3, 2026
