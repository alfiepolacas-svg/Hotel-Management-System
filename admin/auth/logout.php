<?php
/**
 * Admin Logout Page
 * 
 * Handles user logout and session cleanup
 */

// Define admin access constant
define('ADMIN_ACCESS', true);

// Load configuration
require_once '../config/constants.php';

// Start session
session_name(SESSION_NAME);
session_start();

// Clear all session variables
$_SESSION = array();

// Delete the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Clear remember me cookie if exists
if (isset($_COOKIE['remember_me'])) {
    setcookie('remember_me', '', time() - 3600, '/');
}

// Destroy the session
session_destroy();

// Redirect to login page with a success message
header("Location: login.php?logout=success");
exit();
?>