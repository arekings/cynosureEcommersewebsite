<?php
/**
 * Clear Admin Session Redirect
 * This script clears any stored redirect URLs from the session
 */

session_start();

// Clear the admin redirect URL if it exists
if (isset($_SESSION['admin_redirect_url'])) {
    unset($_SESSION['admin_redirect_url']);
    echo "✓ Admin redirect URL cleared from session.\n";
} else {
    echo "✓ No admin redirect URL found in session.\n";
}

// Clear any error/success messages
if (isset($_SESSION['error'])) {
    unset($_SESSION['error']);
    echo "✓ Error messages cleared.\n";
}

if (isset($_SESSION['success'])) {
    unset($_SESSION['success']);
    echo "✓ Success messages cleared.\n";
}

echo "\n";
echo "========================================\n";
echo "SESSION CLEARED\n";
echo "========================================\n";
echo "\n";
echo "You can now login at: admin_page/login.php\n";
echo "\n";
echo "Your login credentials:\n";
echo "Username: admin\n";
echo "Password: admin123\n";
echo "========================================\n";
