<?php
/**
 * Authentication Check
 * 
 * This file should be included at the top of every protected page
 * It verifies that the user is logged in and has a valid session
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['username'])) {
    // Store the requested URL for redirect after login
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    
    // Redirect to login page
    header("Location: " . AUTH_URL . "login.php");
    exit();
}

// Optional: Check session timeout
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_LIFETIME)) {
    // Session has expired
    session_unset();
    session_destroy();
    header("Location: " . AUTH_URL . "login.php?expired=1");
    exit();
}

// Update last activity time
$_SESSION['last_activity'] = time();

// Optional: Regenerate session ID periodically for security
if (!isset($_SESSION['last_regeneration'])) {
    $_SESSION['last_regeneration'] = time();
} elseif (time() - $_SESSION['last_regeneration'] > 300) { // Every 5 minutes
    session_regenerate_id(true);
    $_SESSION['last_regeneration'] = time();
}

// Make user data available globally
$current_user = [
    'id' => $_SESSION['user_id'],
    'username' => $_SESSION['username'],
    'email' => $_SESSION['email'] ?? '',
    'gender' => $_SESSION['gender'] ?? '',
    'profile_picture' => $_SESSION['profile_picture'] ?? ''
];

// Function to check if user has specific permission (for future role-based access)
function hasPermission($permission) {
    // For now, all logged-in users have all permissions
    // In the future, implement role-based permissions
    return true;
}

// Function to get current user data
function getCurrentUser() {
    global $current_user;
    return $current_user;
}

// Function to update session user data
function updateSessionUser($data) {
    if (isset($data['username'])) $_SESSION['username'] = $data['username'];
    if (isset($data['email'])) $_SESSION['email'] = $data['email'];
    if (isset($data['gender'])) $_SESSION['gender'] = $data['gender'];
    if (isset($data['profile_picture'])) $_SESSION['profile_picture'] = $data['profile_picture'];
}
?>