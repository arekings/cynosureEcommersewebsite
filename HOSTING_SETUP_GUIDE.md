# Hosting Setup Guide for Cynosure Ventures Marketplace

## Domain Structure on HostPinnacle

When you host your website on HostPinnacle, your domain structure will be:

### Customer-Facing Website
**Main Domain:** `https://cynosureventures.co.ke/`

**Accessible Pages:**
- Home: `https://cynosureventures.co.ke/`
- Products: `https://cynosureventures.co.ke/products.php`
- Product Details: `https://cynosureventures.co.ke/product-detail.php?id=1`
- Cart: `https://cynosureventures.co.ke/cart.php`
- Checkout: `https://cynosureventures.co.ke/checkout.php`
- About: `https://cynosureventures.co.ke/about.php`
- Contact: `https://cynosureventures.co.ke/contact.php`
- Services: `https://cynosureventures.co.ke/services.php`
- Login: `https://cynosureventures.co.ke/login.php`
- Register: `https://cynosureventures.co.ke/register.php`
- Orders: `https://cynosureventures.co.ke/orders.php`
- Profile: `https://cynosureventures.co.ke/profile.php`
- Track Order: `https://cynosureventures.co.ke/track-order.php`
- Addresses: `https://cynosureventures.co.ke/addresses.php`
- Wallet: `https://cynosureventures.co.ke/wallet.php`

### Admin Panel
**Admin URL:** `https://cynosureventures.co.ke/admin_page/`

**Accessible Pages:**
- Admin Login: `https://cynosureventures.co.ke/admin_page/login.php`
- Admin Dashboard: `https://cynosureventures.co.ke/admin_page/index.php`
- Products Management: `https://cynosureventures.co.ke/admin_page/products/`
- Orders Management: `https://cynosureventures.co.ke/admin_page/orders/`
- Customers: `https://cynosureventures.co.ke/admin_page/customers/`
- Categories: `https://cynosureventures.co.ke/admin_page/categories/`
- POS System: `https://cynosureventures.co.ke/admin_page/pos/`
- Reports: `https://cynosureventures.co.ke/admin_page/reports/`
- Settings: `https://cynosureventures.co.ke/admin_page/settings/`
- Team: `https://cynosureventures.co.ke/admin_page/team/`

## Configuration Details

### Database Configuration (config.php)
```php
define('DB_HOST', 'localhost');  // Use 'localhost' for HostPinnacle (not '127.0.0.1')
define('DB_NAME', 'cynosure_market');
define('DB_USER', 'cynosure_Admin');
define('DB_PASS', 'Cynosure@2030');
define('SITE_NAME', 'Cynosure Market');
define('SITE_URL', 'https://cynosureventures.co.ke/admin');
define('ADMIN_PATH', 'admin_page/');
define('ADMIN_BASE_URL', SITE_URL . '/admin_page/');
```

**Important:** On HostPinnacle, DB_HOST should be 'localhost' (not '127.0.0.1'). If you still get database connection errors, check HostPinnacle's MySQL hostname in cPanel.

### SEO Configuration (seo-config.php)
```php
define('SITE_NAME', 'Cynosure Market');
define('SITE_URL', 'https://cynosureventures.co.ke');
define('SITE_DESCRIPTION', 'Cynosure Market - Your trusted Kenya marketplace for quality sweets, wholesale sweets, and cynosure products. Order sweets online with fast delivery and secure M-Pesa payments.');
define('SITE_KEYWORDS', 'cynosureventures, marketplace, cynosuremarketplace, kenya marketplace, cynosureventures, sweets, order sweets, wholesale sweets, cynosure products, online shopping, e-commerce, Kenya, M-Pesa, fast delivery');
```

## Hosting Steps

### 1. Upload Files to HostPinnacle

**Using File Manager:**
1. Log in to HostPinnacle cPanel
2. Go to File Manager
3. Navigate to `public_html` directory
4. Upload all files from your local `c:/xampp/htdocs/admin` folder

**Using FTP:**
1. Use an FTP client (FileZilla, WinSCP, etc.)
2. Connect to HostPinnacle FTP server
3. Navigate to `public_html` directory
4. Upload all files

### 2. Create Database on HostPinnacle

1. Log in to HostPinnacle cPanel
2. Go to MySQL Database Wizard
3. Create a new database (e.g., `cynosure_market`)
4. Create a new database user (e.g., `cynosure_Admin`)
5. Set a strong password (e.g., `Cynosure@2030`)
6. Add the user to the database with ALL PRIVILEGES

### 3. Import Database

**Using phpMyAdmin:**
1. Go to phpMyAdmin in cPanel
2. Select your database
3. Click on "Import" tab
4. Choose your local database export file
5. Click "Go" to import

**Using Command Line:**
```bash
mysqldump -u root -p cynosure_market > cynosure_market.sql
mysql -u cynosure_Admin -p cynosure_market < cynosure_market.sql
```

### 4. Update Configuration Files

**config.php** - Already updated with your details:
```php
define('DB_HOST', '127.0.0.1');  // May need to change to 'localhost' on HostPinnacle
define('DB_NAME', 'cynosure_market');
define('DB_USER', 'cynosure_Admin');
define('DB_PASS', 'Cynosure@2030');
```

**Note:** On HostPinnacle, DB_HOST might need to be 'localhost' instead of '127.0.0.1'. Check with HostPinnacle documentation.

### 5. Set File Permissions

**Important Directories:**
- `assets/images/products/` - 755 (read/write for owner, read for others)
- `assets/uploads/` - 755
- `error_log` - 644 (read/write for owner, read for others)

**Important Files:**
- `config.php` - 644 (read/write for owner, read for others)
- `database.php` - 644
- All PHP files - 644

### 6. Enable SSL Certificate

1. Log in to HostPinnacle cPanel
2. Go to SSL/TLS Status
3. Enable Let's Encrypt SSL certificate (free)
4. Or purchase a premium SSL certificate

**Force HTTPS:** Add to `.htaccess` file:
```apache
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

### 7. Test Your Website

1. **Customer Site:** Visit `https://cynosureventures.co.ke/`
2. **Admin Panel:** Visit `https://cynosureventures.co.ke/admin_page/login.php`
3. **Test Database:** Try to browse products
4. **Test Login:** Try to login as admin
5. **Test Cart:** Add items to cart

## SEO Setup

### 1. Submit Sitemap to Search Engines

**Google Search Console:**
1. Go to https://search.google.com/search-console
2. Add your property: `https://cynosureventures.co.ke/`
3. Verify ownership (HTML file, DNS, or Google Analytics)
4. Go to Sitemaps section
5. Submit: `https://cynosureventures.co.ke/sitemap.php`

**Bing Webmaster Tools:**
1. Go to https://www.bing.com/webmasters
2. Add your site
3. Verify ownership
4. Submit sitemap: `https://cynosureventures.co.ke/sitemap.php`

### 2. Test SEO Features

**Meta Tags:**
- Visit any page
- Right-click → View Page Source
- Check for meta tags (title, description, keywords)

**Open Graph Tags:**
- Use Facebook Sharing Debugger: https://developers.facebook.com/tools/debug/
- Enter your URL
- Check if Open Graph tags are working

**Twitter Cards:**
- Use Twitter Card Validator: https://cards-dev.twitter.com/validator
- Enter your URL
- Check if Twitter Card tags are working

**Structured Data:**
- Use Google Rich Results Test: https://search.google.com/test/rich-results
- Enter your URL
- Check if Schema.org structured data is valid

**Robots.txt:**
- Visit: `https://cynosureventures.co.ke/robots.txt`
- Verify it's accessible and correct

**Sitemap:**
- Visit: `https://cynosureventures.co.ke/sitemap.php`
- Verify it generates XML correctly

## Troubleshooting

### Common Issues

**1. Database Connection Error**
- Check DB_HOST (try 'localhost' instead of '127.0.0.1')
- Verify DB_NAME, DB_USER, DB_PASS are correct
- Ensure database user has ALL PRIVILEGES

**2. 404 Not Found Errors**
- Check file permissions
- Verify files are uploaded to correct directory
- Check .htaccess file

**3. Images Not Loading**
- Check file permissions on `assets/images/products/`
- Verify image paths in database
- Check if images exist on server

**4. Admin Panel Not Accessible**
- Check if `admin_page/` directory exists
- Verify file permissions
- Check if login credentials are correct

**5. SEO Meta Tags Not Showing**
- Clear browser cache
- Check if `header.php` is included correctly
- Verify `seo-config.php` is included

## Security Recommendations

### 1. Protect Admin Area
- Use strong passwords
- Enable two-factor authentication (if available)
- Limit login attempts
- Use HTTPS only

### 2. Protect Configuration Files
- Set correct file permissions (644)
- Block access via .htaccess:
```apache
<FilesMatch "^(config\.php|database\.php|seo-config\.php)$">
    Order Allow,Deny
    Deny from all
</FilesMatch>
```

### 3. Regular Backups
- Backup database weekly
- Backup files monthly
- Store backups off-site

### 4. Monitor Logs
- Check error_log regularly
- Monitor access logs
- Set up alerts for suspicious activity

## Performance Optimization

### 1. Enable Caching
- Use browser caching
- Enable server-side caching
- Use CDN for static assets

### 2. Optimize Images
- Compress images before upload
- Use WebP format
- Implement lazy loading

### 3. Minify CSS/JS
- Combine CSS files
- Combine JS files
- Minify code

### 4. Use CDN
- Serve static assets via CDN
- Reduce server load
- Improve load times

## Maintenance

### Regular Tasks

**Daily:**
- Check error logs
- Monitor site uptime

**Weekly:**
- Backup database
- Check for broken links
- Review security logs

**Monthly:**
- Update PHP and dependencies
- Review SEO performance
- Check keyword rankings

**Quarterly:**
- Review and update content
- Optimize database
- Review security settings

## Contact & Support

**HostPinnacle Support:**
- Check HostPinnacle documentation
- Contact HostPinnacle support for hosting issues

**SEO Support:**
- Google Search Console Help
- Bing Webmaster Guidelines
- Moz SEO Guide

## Summary

Your Cynosure Ventures Marketplace is now fully configured for hosting on HostPinnacle with:

✅ Correct domain: `https://cynosureventures.co.ke`
✅ Database configuration updated
✅ SEO features implemented
✅ Admin panel accessible at `/admin_page/`
✅ Customer site at root directory
✅ All SEO files configured with correct domain

Follow the hosting steps above to deploy your website successfully!
