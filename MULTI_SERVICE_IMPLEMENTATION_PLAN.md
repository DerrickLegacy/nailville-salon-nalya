# Multiple Services Per Transaction - Implementation Plan

## Requirements Summary

### 1. Multiple Services Selection
- Allow selecting multiple services per receipt/transaction
- Use checkboxes instead of dropdown
- Calculate total amount from selected services
- Save all selected services

### 2. Database Structure
Need a many-to-many relationship:
- `transactions` table (existing)
- `services` table (existing)
- `transaction_services` pivot table (NEW)

### 3. UI Changes
- Replace single select dropdown with checkbox list
- Show selected services with individual prices
- Display total calculated amount
- Both Income and Expense forms

### 4. Display Changes
- Show all services for a transaction in table
- Display as comma-separated or badge list

### 5. Additional Requirements
- Activity logs link in settings menu
- created_at timestamps in ALL tables (not just transactions)

## Database Changes Required

### New Pivot Table: `transaction_services`
```sql
CREATE TABLE `transaction_services` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `transaction_id` bigint unsigned NOT NULL,
  `service_id` int unsigned NOT NULL,
  `quantity` int DEFAULT 1,
  `price_at_time` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `transaction_services_transaction_id_foreign` (`transaction_id`),
  KEY `transaction_services_service_id_foreign` (`service_id`),
  CONSTRAINT `transaction_services_transaction_id_foreign` 
    FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `transaction_services_service_id_foreign` 
    FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE
);
```

### Migration for Backward Compatibility
- Keep `service_description` column for now
- Gradually migrate data to new structure
- Support both old (single) and new (multiple) methods

## Implementation Steps

### Phase 1: Database Setup
1. Create migration for `transaction_services` table
2. Run migration
3. Create `TransactionService` model

### Phase 2: Backend Updates
1. Update `TransactionController@store` to handle multiple services
2. Update `TransactionController@update` to handle multiple services
3. Update `TransactionController@getRecords` to include services
4. Add relationship methods to Transaction model

### Phase 3: Frontend - Income Form
1. Replace service dropdown with checkbox list
2. Add JavaScript to calculate total from checked services
3. Update form submission to send array of services
4. Style checkbox list with prices

### Phase 4: Frontend - Expense Form
1. Same as income form
2. Handle salary calculation for selected employee

### Phase 5: Display Updates
1. Update transaction table to show multiple services
2. Show services as badges or comma-separated
3. Update detail view

### Phase 6: Activity Logs Integration
1. Add "Activity Logs" link to settings dropdown
2. Ensure all tables use created_at timestamps

### Phase 7: Global Timestamp Updates
1. Update all DataTable configurations
2. Change from custom date formats to created_at
3. Format: Y-m-d H:i throughout

## UI/UX Design

### Service Selection (Checkbox List)
```
☐ Haircut - UGX 25,000
☐ Hair Plaiting - UGX 35,000
☐ Manicure - UGX 15,000
☐ Pedicure - UGX 15,000
☑ Hair Treatment - UGX 50,000
☑ Massage - UGX 40,000

Selected Services Total: UGX 90,000
```

### Transaction Display
```
Receipt: RCP-0045
Services: Hair Treatment, Massage
Amount: UGX 90,000
Date: 2026-12-03 20:42
```

## Backward Compatibility

### Handling Existing Transactions
- Transactions created before this feature have `service_description` as single ID
- Need migration script to populate `transaction_services` from existing data
- Keep displaying old transactions correctly

### Migration Script
```php
// Migrate existing transactions to new structure
$transactions = Transaction::whereNotNull('service_description')->get();

foreach ($transactions as $transaction) {
    if (is_numeric($transaction->service_description)) {
        $service = Service::find($transaction->service_description);
        if ($service) {
            $transaction->services()->attach($service->id, [
                'quantity' => 1,
                'price_at_time' => $service->price,
            ]);
        }
    }
}
```

## Files to Create

1. `database/migrations/YYYY_MM_DD_create_transaction_services_table.php`
2. `app/Models/TransactionService.php`
3. Migration script for existing data

## Files to Modify

### Controllers
1. `app/Http/Controllers/TransactionController.php`
   - store() method
   - update() method
   - getRecords() method

### Models
2. `app/Models/Transaction.php`
   - Add services() relationship

### Views
3. `resources/views/pages/transactions/transactions-income.blade.php`
   - Replace dropdown with checkboxes
   - Add total calculation JavaScript

4. `resources/views/pages/transactions/transactions-expense.blade.php`
   - Replace dropdown with checkboxes
   - Add total calculation JavaScript

5. `resources/views/pages/transactions/edit.blade.php`
   - Update to show/edit multiple services

### Global Changes
6. All DataTable views - update to use created_at

## Testing Checklist

- [ ] Create transaction with single service (backward compatibility)
- [ ] Create transaction with multiple services
- [ ] Edit transaction and change services
- [ ] Delete transaction with multiple services
- [ ] View transaction details showing all services
- [ ] Calculate correct total from selected services
- [ ] Activity logging works with multiple services
- [ ] Old transactions still display correctly
- [ ] All tables show created_at timestamps

## Estimated Complexity
- **Database**: Medium (new table, relationships)
- **Backend**: Medium (handle arrays, relationships)
- **Frontend**: High (UI changes, JavaScript for calculations)
- **Testing**: High (backward compatibility critical)

## Deployment Considerations

1. Run migration first
2. Run data migration script for existing transactions
3. Deploy code
4. Test thoroughly
5. Monitor for issues

## Alternative Approaches

### Option A: Simple Concatenation (Quick)
- Just allow comma-separated service names
- No pivot table needed
- Loses structured data
- **NOT RECOMMENDED**

### Option B: JSON Column (Medium)
- Store services as JSON array in transactions table
- No pivot table needed
- Harder to query
- Loses referential integrity

### Option C: Pivot Table (Recommended) ✅
- Proper many-to-many relationship
- Can track price at time of sale
- Can add quantity
- Maintains data integrity
- **RECOMMENDED**

We'll go with Option C for best practice.

## Timeline Estimate

- Phase 1 (Database): 30 minutes
- Phase 2 (Backend): 1 hour
- Phase 3-4 (Frontend Forms): 2 hours
- Phase 5 (Display): 1 hour
- Phase 6 (Activity Logs Link): 15 minutes
- Phase 7 (Global Timestamps): 1 hour
- Testing: 1 hour

**Total: ~6-7 hours of development**

## Priority Order

1. **High Priority**: Multiple services selection
2. **High Priority**: Database structure
3. **Medium Priority**: Display updates
4. **Low Priority**: Activity logs link
5. **Low Priority**: Global timestamp updates

Shall we proceed with implementation?
