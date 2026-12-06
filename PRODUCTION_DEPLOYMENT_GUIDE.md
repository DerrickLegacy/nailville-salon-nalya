# Production Deployment Guide

## Issue: SVG and Assets Not Loading (404 Errors)

### Problem
- Files work locally but return 404 on production
- Example: `https://nailville-salon-nalya.kenvies.com/svg/loading.svg` returns 404
- The file exists in `public/svg/loading.svg` locally

---

## Solution Steps

### Step 1: Upload Missing Files to Production

Upload the entire `public/svg/` directory to your production server:

**Files to Upload:**
```
public/svg/loading.svg
```

**How to Upload (Choose one method):**

#### Method A: Via FTP/SFTP
1. Connect to your server using FileZilla or similar
2. Navigate to your project's `public` folder
3. Upload the `svg` folder with all its contents
4. Ensure permissions are set to 755 for directories and 644 for files

#### Method B: Via cPanel File Manager
1. Login to cPanel
2. Go to File Manager
3. Navigate to `public_html` or your project directory
4. Upload the `svg` folder
5. Right-click folder → Permissions → Set to 755
6. Right-click files inside → Permissions → Set to 644

#### Method C: Via SSH/Command Line
```bash
# On your production server
cd /path/to/your/project/public
mkdir -p svg
chmod 755 svg

# Then upload the file
# (use scp, rsync, or git pull)
```

---

### Step 2: Verify File Permissions

On your production server, run:

```bash
cd /path/to/your/project
chmod -R 755 public/svg
chmod 644 public/svg/*.svg
```

---

### Step 3: Check .htaccess Rules

Ensure your `public/.htaccess` file has proper rules. It should include:

```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    
    # Serve existing files/directories directly
    RewriteCond %{REQUEST_FILENAME} -f [OR]
    RewriteCond %{REQUEST_FILENAME} -d
    RewriteRule ^ - [L]
    
    # Send everything else to index.php
    RewriteRule ^ index.php [L]
</IfModule>
```

---

### Step 4: Clear All Caches

On production server, run:

```bash
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan optimize:clear
```

---

### Step 5: Verify File Access

Test the file directly in browser:
```
https://nailville-salon-nalya.kenvies.com/svg/loading.svg
```

It should display the animated SVG loader.

---

## Checklist

- [ ] Upload `public/svg/loading.svg` to production
- [ ] Set folder permissions to 755
- [ ] Set file permissions to 644
- [ ] Verify .htaccess exists and is correct
- [ ] Clear all Laravel caches
- [ ] Clear browser cache (Ctrl+Shift+R)
- [ ] Test SVG URL directly in browser
- [ ] Test notifications page

---

## Additional Files That May Be Missing

If you have other assets that work locally but fail in production, check these directories:

```
public/
├── svg/
│   └── loading.svg          ← Missing
├── images/
│   └── default-avatar.png   ← Check if exists
├── js/
├── css/
└── ...
```

---

## Common Issues & Solutions

### Issue: Still getting 404 after upload
**Solution:** 
- Clear browser cache (Ctrl+Shift+R)
- Check file actually uploaded to correct location
- Verify web server user has read permissions

### Issue: Permission Denied
**Solution:**
```bash
chown -R www-data:www-data public/svg
chmod -R 755 public/svg
```
(Replace `www-data` with your server's web user, might be `apache`, `nginx`, or `nobody`)

### Issue: Works with /public/ in URL but not without
**Solution:**
- Your document root is set incorrectly
- It should point to `/path/to/project/public`, not `/path/to/project`
- Fix this in Apache/Nginx config or cPanel

---

## Quick Test Commands

```bash
# Check if file exists on production
ls -la public/svg/loading.svg

# Check file permissions
ls -lah public/svg/

# Test with curl
curl https://nailville-salon-nalya.kenvies.com/svg/loading.svg

# Should return SVG content, not 404
```

---

## Notification System Files Checklist

After uploading missing SVG, also run the notification database backfill:

```bash
# In phpMyAdmin or MySQL command line
source BACKFILL_NOTIFICATION_DATA.sql
```

This ensures your notifications have all the required data populated.

---

## Support

If issues persist:
1. Check Laravel logs: `storage/logs/laravel.log`
2. Check web server error logs
3. Verify all files from local exist on production
4. Compare file structure between local and production

---

**Last Updated:** December 6, 2026
