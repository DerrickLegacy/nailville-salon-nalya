#!/bin/bash

# Quick Notification System Test Script
# This script helps you verify the notification fixes

echo "=========================================="
echo "   NOTIFICATION SYSTEM - QUICK TEST"
echo "=========================================="
echo ""

# Colors
GREEN='\033[0;32m'
RED='\033[0;31m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

echo -e "${YELLOW}Step 1: Clearing Laravel Cache${NC}"
php artisan cache:clear
php artisan view:clear
echo -e "${GREEN}✓ Cache cleared${NC}"
echo ""

echo -e "${YELLOW}Step 2: Running Database Verification${NC}"
echo "This will show you the status of your notifications..."
echo ""
echo "Run this SQL query in phpMyAdmin or MySQL:"
echo "---"
cat VERIFY_NOTIFICATIONS.sql
echo "---"
echo ""

echo -e "${YELLOW}Step 3: Testing Checklist${NC}"
echo ""
echo "Please test the following manually:"
echo ""
echo "1. [ ] Go to: http://127.0.0.1:8002/notifications"
echo "   - Check if notifications display properly"
echo "   - Look for service names, payment methods, customer names"
echo "   - Check if amounts are formatted (UGX XX,XXX)"
echo "   - Look for action badges (created/updated/deleted)"
echo ""
echo "2. [ ] Click on any notification"
echo "   - Check if detail page loads without errors"
echo "   - Verify all transaction details show in grid"
echo "   - Check if 'View Transaction Details' button works"
echo ""
echo "3. [ ] Create a new transaction"
echo "   - Go to: http://127.0.0.1:8002/transactions/income"
echo "   - Add a new income transaction"
echo "   - Check notifications page for new notification"
echo "   - Verify all fields are populated"
echo ""
echo "=========================================="
echo -e "${GREEN}Script complete!${NC}"
echo ""
echo -e "${YELLOW}Next Steps:${NC}"
echo "1. Run BACKFILL_NOTIFICATION_DATA.sql in phpMyAdmin (if not done)"
echo "2. Test the URLs above"
echo "3. Create a test transaction"
echo "4. Report any issues"
echo ""
echo "=========================================="
