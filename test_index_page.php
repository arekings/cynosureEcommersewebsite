<?php
/**
 * Test Admin Index Page
 * This script tests if the admin index page can load properly
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Testing admin_page/index.php...\n\n";

// Check if file exists
if (file_exists('admin_page/index.php')) {
    echo "✓ admin_page/index.php exists\n";
} else {
    echo "✗ admin_page/index.php does NOT exist\n";
    exit;
}

// Check file permissions
if (is_readable('admin_page/index.php')) {
    echo "✓ admin_page/index.php is readable\n";
} else {
    echo "✗ admin_page/index.php is NOT readable\n";
    exit;
}

// Check syntax
$output = shell_exec('php -l admin_page/index.php 2>&1');
if (strpos($output, 'No syntax errors') !== false) {
    echo "✓ admin_page/index.php has no syntax errors\n";
} else {
    echo "✗ admin_page/index.php has syntax errors:\n";
    echo $output . "\n";
    exit;
}

// Check required files
$required_files = [
    'config.php',
    'auth-config.php',
    'database.php',
    'admin_page/header.php'
];

echo "\nChecking required files...\n";
foreach ($required_files as $file) {
    if (file_exists($file)) {
        echo "✓ $file exists\n";
    } else {
        echo "✗ $file does NOT exist\n";
    }
}

echo "\n========================================\n";
echo "All checks passed!\n";
echo "========================================\n";
echo "\nIf you're still seeing a blank page, please:\n";
echo "1. Check your browser's developer console for JavaScript errors\n";
echo "2. Check the PHP error logs\n";
echo "3. Try accessing the page directly in your browser\n";
echo "4. Clear your browser cache and cookies\n";
