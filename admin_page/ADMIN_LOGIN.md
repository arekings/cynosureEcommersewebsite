# Admin Login Credentials

## Default Login Information

**Username:** `admin`  
**Password:** `admin123`

## How to Login

1. Navigate to: `http://localhost/admin/admin_page/login.php`
2. Enter the username: `admin`
3. Enter the password: `admin123`
4. Click "Sign in to Admin"

## Password Reset Tools

### Quick Setup Script
If you ever need to reset the admin password to the default:

```bash
php admin_page/setup_admin.php
```

This will reset the password to `admin123` automatically.

### Web-Based Password Reset
For a more user-friendly interface with the ability to set custom passwords:

1. Navigate to: `http://localhost/admin/admin_page/reset_admin_password.php`
2. Enter the admin username (e.g., "admin")
3. Enter your desired new password (minimum 6 characters)
4. Click "Reset Password"
5. Use the new password to login

## Important Security Notes

⚠️ **CHANGE THE DEFAULT PASSWORD IMMEDIATELY AFTER FIRST LOGIN!**

The default password `admin123` is publicly known and should be changed as soon as you successfully login.

## Troubleshooting

### If you cannot login:

1. **Run the setup script:**
   ```bash
   php admin_page/setup_admin.php
   ```

2. **Use the web-based reset tool:**
   - Visit `http://localhost/admin/admin_page/reset_admin_password.php`
   - Reset the password to a known value

3. **Clear session redirect URLs:**
   ```bash
   php admin_page/clear_session.php
   ```
   This clears any stored redirect URLs that might cause login issues.

4. **Fix database issues:**
   ```bash
   php fix_admin_database.php
   ```
   This script checks and fixes all missing columns/tables needed for the admin dashboard.

5. **Check database connection:**
   - Ensure your MySQL/XAMPP server is running
   - Verify database credentials in `config.php`

6. **Verify admin table exists:**
   - The admin table should have been created by `admin_page/create_admin_tables.sql`
   - If not, run the SQL file in phpMyAdmin or MySQL CLI

### If you get database errors after login:

Run the database fix script:
```bash
php fix_admin_database.php
```

This will:
- Add missing `payment_status` column to orders table
- Add missing `source` column to orders table
- Create missing `settings` table
- Verify all admin tables exist

### If you're redirected to a non-existent page after login:

This issue has been fixed. The admin dashboard was incorrectly redirecting to `dashboard.php` which doesn't exist. The correct redirect is now to `admin_page/index.php`.

If you still experience this issue:
1. Clear your browser cookies and session data
2. Run the session clear script: `php admin_page/clear_session.php`
3. Try logging in again

## Admin Roles

The system supports three admin roles:

- **super_admin**: Full access to all features
- **admin**: Standard administrative access
- **moderator**: Limited access for content moderation

The default admin account has the `super_admin` role.

## Support

If you continue to experience issues:

1. Check the error logs in `admin_page/error_log`
2. Verify your database connection in `config.php`
3. Ensure all required tables exist in your database
