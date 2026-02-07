<?php
// Simple test to check if login page loads
$page_title = "Login Test";
include 'header.php';
?>

<div class="min-h-screen bg-gray-50 flex flex-col justify-center py-12 sm:px-6 lg:px-8">
    <div class="sm:mx-auto sm:w-full sm:max-w-md">
        <div class="bg-white py-8 px-4 shadow sm:rounded-lg sm:px-10">
            <h2 class="text-2xl font-bold text-gray-900 mb-4">Login Test Page</h2>
            <p class="text-gray-600 mb-4">If you can see this page, the login system is working.</p>
            <p class="text-gray-600 mb-4">Current URL: <?php echo $_SERVER['REQUEST_URI']; ?></p>
            <p class="text-gray-600 mb-4">SITE_URL: <?php echo defined('SITE_URL') ? SITE_URL : 'Not defined'; ?></p>
            <a href="login.php" class="text-blue-600 hover:text-blue-500">Go to Login Page</a>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
