# Multiple Services Per Transaction - Detailed Specification

## Executive Summary

Enable recording multiple services on a single receipt/transaction to avoid wasting receipt book papers and accurately reflect real-world scenarios where customers receive multiple services in one visit.

## Business Problem

**Current State:**
- One transaction = One service only
- If customer gets haircut + plaiting, requires 2 separate receipts
- Wastes receipt book papers
- Complicates accounting (multiple entries for one customer visit)
- Doesn't match real salon workflow

**Desired State:**
- One transaction = Multiple services
- One receipt can list: Haircut, Plaiting, Massage, etc.
- Single entry, accurate total
- Matches actual business process

## Functional Requirements

### FR-1: Multiple Service Selection
**As a** salon manager  
**I want to** select multiple services when creating a transaction  
**So that** I can record all services provided to a customer on one receipt

**Acceptance Criteria:**
- Service selection shows as checkboxes (not dropdown)
- Can select 1 or more services
- Each service shows its price
- Cannot submit without selecting at least one service
- Works for both Income and Expense transactions

### FR-2: Automatic Total Calculation
**As a** salon manager  
**I want** the total amount to calculate automatically  
**So that** I don't make calculation errors

**Acceptance Criteria:**
- Total updates in real-time as services are checked/unchecked
- Amount field is auto-filled (can be manually adjusted)
- Shows clear breakdown of selected services

### FR-3: Transaction Display
**As a** salon manager  
**I want to** see all services listed for each transaction  
**So that** I know exactly what was provided

**Acceptance Criteria:**
- Transaction table shows all services (comma-separated or badges)
- Detail view shows full service list with individual prices
- Export/PDF includes all services

### FR-4: Edit Existing Transactions
**As a** salon manager  
**I want to** edit services on existing transactions  
**So that** I can correct mistakes

**Acceptance Criteria:**
- Edit form pre-selects current services
- Can add/remove services
- Recalculates total
- Logs changes in activity log

### FR-5: Backward Compatibility
**As a** system administrator  
**I want** existing transactions to continue working  
**So that** historical data is preserved

**Acceptance Criteria:**
- Old single-service transactions display correctly
- Migration script converts old data to new format
- No data loss during migration

### FR-6: Activity Logs Access
**As an** administrator  
**I want** easy access to activity logs from settings  
**So that** I can quickly monitor system activity

**Acceptance Criteria:**
- "Activity Logs" link in settings menu/page
- Opens activity logs page
- Only visible to admins

### FR-7: Consistent Timestamps
**As a** user  
**I want** all tables to show created_at with time  
**So that** I have complete audit trails everywhere

**Acceptance Criteria:**
- All DataTables show format: `YYYY-MM-DD HH:MM`
- Consistent across: employees, services, inventory, etc.
- Newest records first (DESC order)

## Non-Functional Requirements

### NFR-1: Performance
- Page load time < 3 seconds even with 1000+ transactions
- Checkbox list renders quickly (< 500ms)
- Total calculation instant (< 100ms)

### NFR-2: Data Integrity
- Foreign key constraints on pivot table
- Cascade deletes prevent orphaned records
- Transaction amount validation

### NFR-3: Usability
- Intuitive checkbox interface
- Clear visual feedback (checked/unchecked)
- Mobile-responsive layout
- Error messages clear and actionable

### NFR-4: Maintainability
- Clean code structure
- Well-documented relationships
- Easy to extend (add quantity, discounts later)

## Database Design

### New Table: transaction_services

```sql
CREATE TABLE `transaction_services` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `transaction_id` bigint(20) unsigned NOT NULL,
  `service_id` int(10) unsigned NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `price_at_time` decimal(12,2) NOT NULL COMMENT 'Price when transaction created',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `transaction_services_transaction_id_foreign` (`transaction_id`),
  KEY `transaction_services_service_id_foreign` (`service_id`),
  KEY `transaction_services_created_at_index` (`created_at`),
  CONSTRAINT `transaction_services_transaction_id_foreign` 
    FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `transaction_services_service_id_foreign` 
    FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
```

### Key Design Decisions

**Why `price_at_time`?**
- Service prices change over time
- Need historical accuracy
- Record price at moment of sale
- Prevents retroactive price changes from affecting past transactions

**Why `quantity`?**
- Future extensibility
- Currently default to 1
- Later can add "2x Haircut" scenarios
- Minimal storage cost, high flexibility

**Why separate table (not JSON)?**
- Queryable (can find all transactions for a service)
- Referential integrity
- Better performance for filtering
- Proper indexing

## UI/UX Design

### Service Selection Interface

**Before (Current):**
```
Service Offered: [Dropdown ▼]
                 ├─ Haircut
                 ├─ Plaiting
                 └─ Massage
Amount: [______]
```

**After (Proposed):**
```
Services: (Select one or more)

□ Haircut                    UGX 25,000
□ Hair Plaiting             UGX 35,000
□ Manicure                  UGX 15,000
□ Pedicure                  UGX 15,000
□ Hair Treatment            UGX 50,000
□ Massage                   UGX 40,000

Selected: 2 services
Total Amount: UGX 90,000 [Can be adjusted]
```

### Visual Design

**Checkbox Styling:**
- Clear checkboxes with hover states
- Price right-aligned for easy scanning
- Selected items highlighted (light background)
- Running total visible at all times

**Responsive Design:**
- Desktop: 2-3 columns of checkboxes
- Tablet: 2 columns
- Mobile: Single column, stacked

### Transaction Table Display

**Compact View (Table):**
```
Receipt ID | Services                      | Amount    | Date
RCP-0045   | Hair Treatment, Massage       | 90,000    | 2026-12-03 20:42
RCP-0046   | Haircut                       | 25,000    | 2026-12-03 21:15
RCP-0047   | Manicure, Pedicure, Massage   | 70,000    | 2026-12-03 22:00
```

**Detailed View (Modal/Page):**
```
Transaction Details
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
Receipt ID: RCP-0045
Date: 2026-12-03 20:42

Services Provided:
  • Hair Treatment .............. UGX 50,000
  • Massage ..................... UGX 40,000
                                  ──────────
  Total ......................... UGX 90,000

Customer: Jane Doe
Payment: Mobile Money
Served by: Alice (Beautician)
Recorded by: Manager John
```

## API Contract

### POST /transactions/store

**Request (New Format):**
```json
{
  "transaction_type": "Income",
  "employee_id": "15",
  "service_ids": [3, 7, 12],  // Array of service IDs
  "receipt_id": "RCP-0045",
  "customer_name": "Jane Doe",
  "amount": 90000,  // Can be adjusted from calculated total
  "payment_method": "MobileMoney",
  "notes": "Regular customer",
  "date": "2026-12-03"
}
```

**Validation Rules:**
```php
'service_ids' => 'required|array|min:1',
'service_ids.*' => 'required|exists:services,id',
'amount' => 'required|numeric|min:0',
// ... other rules
```

**Response:**
```json
{
  "success": true,
  "message": "Transaction saved successfully!",
  "transaction_id": 8293,
  "services_count": 3
}
```

### GET /transactions/list

**Response (Enhanced):**
```json
{
  "data": [
    {
      "id": 8293,
      "receipt_id": "RCP-0045",
      "created_at": "2026-12-03 20:42",
      "amount": 90000,
      "services": [
        {"id": 3, "name": "Hair Treatment", "price": 50000},
        {"id": 7, "name": "Massage", "price": 40000}
      ],
      "services_summary": "Hair Treatment, Massage",
      "employee": {...},
      "recordedBy": {...}
    }
  ]
}
```

## Migration Strategy

### Phase 1: Database Migration (Safe)
1. Create `transaction_services` table
2. Keep existing `service_description` column
3. No breaking changes yet

### Phase 2: Data Migration (Automated)
```php
// Command: php artisan migrate:transaction-services

// Migrate existing single-service transactions
Transaction::whereNotNull('service_description')
    ->whereDoesntHave('services')  // Not already migrated
    ->chunk(100, function ($transactions) {
        foreach ($transactions as $transaction) {
            if (is_numeric($transaction->service_description)) {
                $service = Service::find($transaction->service_description);
                if ($service) {
                    $transaction->services()->attach($service->id, [
                        'quantity' => 1,
                        'price_at_time' => $service->price,
                        'created_at' => $transaction->created_at,
                    ]);
                }
            }
        }
    });
```

### Phase 3: Code Deployment (Gradual)
1. Deploy backend with multi-service support
2. Keep backward compatibility for reads
3. New transactions use new format
4. Old transactions continue working

### Phase 4: Verification (Post-deploy)
1. Check all old transactions display correctly
2. Verify new multi-service transactions save properly
3. Test edit functionality
4. Confirm activity logging works

### Phase 5: Cleanup (Optional, Future)
- After 100% confidence, can deprecate old `service_description`
- Or keep both for maximum compatibility

## Activity Logging

### Log Multi-Service Changes

**Before:**
```json
{
  "action": "update",
  "old_values": {"service_description": "3"},
  "new_values": {"service_description": "7"}
}
```

**After:**
```json
{
  "action": "update",
  "old_values": {
    "services": [
      {"id": 3, "name": "Hair Treatment"}
    ]
  },
  "new_values": {
    "services": [
      {"id": 3, "name": "Hair Treatment"},
      {"id": 7, "name": "Massage"}
    ]
  }
}
```

## Testing Scenarios

### Unit Tests
- [ ] Can create transaction with single service
- [ ] Can create transaction with multiple services (2, 5, 10)
- [ ] Cannot create transaction with zero services
- [ ] Cannot create transaction with invalid service IDs
- [ ] Price validation works
- [ ] Relationship methods return correct data

### Integration Tests
- [ ] Form submission saves to pivot table
- [ ] Edit updates pivot table correctly
- [ ] Delete cascades to pivot table
- [ ] Old transactions display correctly
- [ ] Activity logging captures changes

### UI/UX Tests
- [ ] Checkboxes render correctly
- [ ] Total calculates in real-time
- [ ] Can check/uncheck services
- [ ] Mobile responsive
- [ ] Error messages display
- [ ] Success messages display

### Edge Cases
- [ ] Service deleted but referenced in old transaction
- [ ] Service price changed after transaction
- [ ] Very long service names
- [ ] Special characters in service names
- [ ] Concurrent edits by multiple users

## Rollback Plan

### If Critical Issue Found

**Step 1: Stop New Transactions**
- Temporarily disable transaction creation
- Display maintenance message

**Step 2: Rollback Code**
```bash
git revert [commit-hash]
git push origin main
```

**Step 3: Database Rollback (if needed)**
```sql
-- Only if pivot table causes issues
DROP TABLE IF EXISTS transaction_services;

-- Restore from backup if needed
mysql -u user -p database < backup_before_migration.sql
```

**Step 4: Verify**
- Test old functionality works
- Check data integrity
- Monitor error logs

**Step 5: Analyze**
- Identify root cause
- Fix issue
- Re-deploy with fix

## Success Metrics

### Quantitative
- 95%+ of transactions use multi-service feature within 1 week
- Page load time remains < 3 seconds
- Zero data loss incidents
- < 5 bugs reported in first week

### Qualitative
- Users report improved workflow
- Receipt paper waste reduced
- Accounting more accurate
- Staff training < 15 minutes

## Documentation Requirements

- [ ] Update user manual
- [ ] Create video tutorial
- [ ] Update API documentation
- [ ] Add code comments
- [ ] Update README
- [ ] Create troubleshooting guide

## Timeline

**Day 1: Database & Backend**
- Create migration
- Create model
- Update controllers
- Run tests

**Day 2: Frontend - Income**
- Update income form
- Add checkbox UI
- Implement calculation
- Test thoroughly

**Day 3: Frontend - Expense**
- Update expense form
- Add checkbox UI
- Handle special cases
- Test thoroughly

**Day 4: Display & Edit**
- Update table display
- Update detail views
- Implement edit form
- Test all scenarios

**Day 5: Polish & Deploy**
- Activity logs link
- Global timestamps
- Final testing
- Deploy to production

## Approval Required From

- [ ] Business Owner (Salon Manager)
- [ ] Technical Lead
- [ ] QA Team
- [ ] End Users (Sample testing)

## Questions & Assumptions

### Questions
1. Should quantity be editable now or later? **Answer: Later, default to 1**
2. Can amount be manually adjusted? **Answer: Yes, but show calculated total**
3. What if service is deleted? **Answer: Keep historical reference**

### Assumptions
1. Services table structure remains unchanged
2. Receipt ID format stays the same
3. Activity logging structure compatible
4. Users have basic checkbox UI knowledge

---

**Prepared by:** AI Development Assistant  
**Date:** December 3, 2026  
**Version:** 1.0  
**Status:** Approved for Implementation
