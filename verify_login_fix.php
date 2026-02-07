<?php
// Verify login.php fix works correctly
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Verify Login Fix</h1>";

echo "<h2>Step 1: Check login.php structure</h2>";

// Read login.php file
$login_content = file_get_contents('login.php');

// Check for issues
$issues = [];

// Check if output buffering is started first
if (strpos($login_content, 'ob_start()') !== false && strpos($login_content, 'ob_start()') < strpos($login_content, 'session_start()')) {
    echo "<p style='color: green;'>✓ Output buffering started before session</p>";
} else {
    echo "<p style='color: red;'>✗ Output buffering not started before session</p>";
    $issues[] = 'Output buffering order';
}

// Check if session is started before HTML
if (strpos($login_content, 'session_start()') !== false && strpos($login_content, 'session_start()') < strpos($login_content, 'include \'header.php\'')) {
    echo "<p style='color: green;'>✓ Session started before header.php</p>";
} else {
    echo "<p style='color: red;'>✗ Session not started before header.php</p>";
    $issues[] = 'Session start order';
}

// Check if login POST is handled before header.php
if (strpos($login_content, 'if ($_SERVER[\'REQUEST_METHOD\']') !== false && strpos($login_content, 'include \'header.php\'') !== false && strpos($login_content, 'if ($_SERVER[\'REQUEST_METHOD\']') < strpos($login_content, 'include \'header.php\'')) {
    echo "<p style='color: green;'>✓ Login POST handled before header.php</p>";
} else {
    echo "<p style='color: red;'>✗ Login POST not handled before header.php</p>";
    $issues[] = 'POST handling order';
}

// Check if output buffer is cleared before redirect
if (strpos($login_content, 'ob_end_clean()') !== false && strpos($login_content, "header('Location:')") !== false && strpos($login_content, 'ob_end_clean()') < strpos($login_content, "header('Location:")) {
    echo "<p style='color: green;'>✓ Output buffer cleared before redirect</p>";
} else {
    echo "<p style='color: red;'>✗ Output buffer not cleared before redirect</p>";
    $issues[] = 'Output buffer clearing';
}

// Check if full URLs are used for redirects
if (strpos($login_content, 'SITE_URL . \'/index.php\'') !== false) {
    echo "<p style='color: green;'>✓ Full URL used for index.php redirect</p>";
} else {
    echo "<p style='color: red;'>✗ Full URL not used for index.php redirect</p>";
    $issues[] = 'Full URL for index redirect';
}

if (strpos($login_content, 'SITE_URL . \'/login.php\'') !== false) {
    echo "<p style='color: green;'>✓ Full URL used for login.php redirect</p>";
} else {
    echo "<p style='color: red;'>✗ Full URL not used for login.php redirect</p>";
    $issues[] = 'Full URL for login redirect';
}

echo "<h2>Step 2: Summary</h2>";

if (empty($issues)) {
    echo "<p style='color: green; font-weight: bold; font-size: 18px;'>✓ All checks passed! Login.php is correctly structured.</p>";
    echo "<p>The login should now work properly.</p>";
} else {
    echo "<p style='color: red; font-weight: bold; font-size: 18px;'>✗ Issues found:</p>";
    echo "<ul>";
    foreach ($issues as $issue) {
        echo "<li>" . htmlspecialchars($issue) . "</li>";
    }
    echo "</ul>";
}

echo "<h2>Step 3: Test Instructions</h2>";
echo "<ol>";
echo "<li>Clear your browser cache (Ctrl+Shift+Delete)</li>";
echo "<li>Navigate to: <a href='login.php' style='color: #9333ea; font-weight: bold;'>login.php</a></li>";
echo "<li>Login with: brianarek2030@gmail.com / Password123!</li>";
echo "<li>The page should redirect to index.php</li>";
echo "</ol>";
?>
