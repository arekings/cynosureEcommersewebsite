<?php
// Test redirect functionality
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Test Redirect Functionality</h1>";

// Start output buffering
if (!ob_get_level()) {
    ob_start();
}

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load config
require_once 'config.php';

echo "<h2>Current Configuration</h2>";
echo "<p>SITE_URL: " . htmlspecialchars(SITE_URL) . "</p>";
echo "<p>Current URL: " . htmlspecialchars('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) . "</p>";

echo "<h2>Test 1: Simple Redirect</h2>";
echo "<p>Attempting to redirect to: " . htmlspecialchars(SITE_URL . '/index.php') . "</p>";

// Clear output buffer
if (ob_get_level()) {
    ob_end_clean();
}

// Try redirect
header('Location: ' . SITE_URL . '/index.php');
exit;

// This should never be reached
echo "<p style='color: red;'>✗ Redirect failed - this line should not appear</p>";
?>
