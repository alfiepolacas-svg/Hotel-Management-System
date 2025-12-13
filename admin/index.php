<?php
/**
 * Admin Panel Entry Point
 * 
 * This file serves as the main entry point for the admin panel
 * It handles routing and includes necessary files
 */

// Define admin access constant
define('ADMIN_ACCESS', true);

// Load configuration
require_once 'config/constants.php';
require_once 'config/database.php';

// Start session
session_name(SESSION_NAME);
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // Redirect to login
    header("Location: " . AUTH_URL . "login.php");
    exit();
}

// Redirect to dashboard
header("Location: " . MODULES_URL . "dashboard/");
exit();
?>