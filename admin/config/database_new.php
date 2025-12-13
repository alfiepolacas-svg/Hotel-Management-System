<?php
/**
 * Database Configuration for New Hotel Management System
 * 
 * This file contains database connection settings
 * Use this file after migrating to hotel_management_system database
 */

// Prevent direct access
if (!defined('ADMIN_ACCESS')) {
    header('HTTP/1.0 403 Forbidden');
    exit('Direct access not permitted');
}

// Database configuration
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "hotel_management_system";  // New database name

// Create connection
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// Check connection
if ($conn->connect_error) {
    // Log error and show user-friendly message
    error_log("Database Connection Failed: " . $conn->connect_error);
    die("Connection failed. Please contact system administrator.");
}

// Set charset to UTF-8
if (!$conn->set_charset("utf8mb4")) {
    error_log("Error loading character set utf8mb4: " . $conn->error);
}

// Set timezone (adjust as needed)
date_default_timezone_set('Asia/Manila');

// Return connection object (for compatibility)
return $conn;
?>