<?php
/**
 * Cynosure Ventures - Sign out
 *
 * Accepts a GET or POST request carrying a valid CSRF token so a third
 * party cannot sign a visitor out without their knowledge.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/auth-config.php';

bootstrap_session();

$token = $_POST['csrf_token'] ?? $_GET['token'] ?? '';
if (!verify_csrf($token)) {
    $_SESSION['error'] = 'The sign out request could not be verified. Please try again.';
    redirect_to(shop_url('index.php'));
}

$wasAdmin = isAdminLoggedIn();

destroy_session();
session_start();
$_SESSION['success'] = 'You have been signed out successfully.';

redirect_to($wasAdmin ? admin_url('login.php') : shop_url('index.php'));
