#!/bin/bash

echo "=========================================="
echo "   PRODUCTION DEPLOYMENT SCRIPT"
echo "=========================================="
echo ""

# Colors
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
NC='\033[0m' # No Color

echo -e "${YELLOW}Step 1: Clearing all Laravel caches...${NC}"
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan optimize:clear
echo -e "${GREEN}✓ All caches cleared${NC}"
echo ""

echo -e "${YELLOW}Step 2: Optimizing for production...${NC}"
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan optimize
echo -e "${GREEN}✓ Optimization complete${NC}"
echo ""

echo -e "${YELLOW}Step 3: Setting correct permissions...${NC}"
chmod -R 755 storage
chmod -R 755 bootstrap/cache
echo -e "${GREEN}✓ Permissions set${NC}"
echo ""

echo -e "${YELLOW}Step 4: Compiling assets (if applicable)...${NC}"
if [ -f "package.json" ]; then
    npm run prod
    echo -e "${GREEN}✓ Assets compiled${NC}"
else
    echo -e "${YELLOW}No package.json found, skipping...${NC}"
fi
echo ""

echo "=========================================="
echo -e "${GREEN}✓ Deployment Complete!${NC}"
echo "=========================================="
echo ""
echo "Next steps for production server:"
echo "1. Run: source BACKFILL_NOTIFICATION_DATA.sql"
echo "2. Clear browser cache"
echo "3. Test notifications page"
echo ""
