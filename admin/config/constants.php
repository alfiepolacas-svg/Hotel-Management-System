<?php
/**
 * Application Constants
 * 
 * Define global constants used throughout the application
 */

// Prevent direct access
if (!defined('ADMIN_ACCESS')) {
    header('HTTP/1.0 403 Forbidden');
    exit('Direct access not permitted');
}

// Application Information
define('APP_NAME', 'Hotel Management System');
define('APP_VERSION', '1.0.0');
define('APP_AUTHOR', 'HotelMS Team');

// Directory Paths
define('ROOT_PATH', dirname(dirname(__FILE__)) . '/');
define('CONFIG_PATH', ROOT_PATH . 'config/');
define('INCLUDES_PATH', ROOT_PATH . 'includes/');
define('MODULES_PATH', ROOT_PATH . 'modules/');
define('ASSETS_PATH', ROOT_PATH . 'assets/');
define('UPLOADS_PATH', ROOT_PATH . 'uploads/');

// URL Paths (adjust based on your server setup)
define('BASE_URL', '/3rd requirements/admin/');
define('ASSETS_URL', BASE_URL . 'assets/');
define('UPLOADS_URL', BASE_URL . 'uploads/');
define('AUTH_URL', BASE_URL . 'auth/');
define('MODULES_URL', BASE_URL . 'modules/');

// File Upload Settings
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/jpg', 'image/png', 'image/gif']);

// Session Settings
define('SESSION_LIFETIME', 3600); // 1 hour
define('SESSION_NAME', 'HOTELMS_ADMIN');

// Security Settings
define('PASSWORD_MIN_LENGTH', 8);
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900); // 15 minutes

// Pagination
define('RECORDS_PER_PAGE', 10);

// Date/Time Format
define('DATE_FORMAT', 'M d, Y');
define('DATETIME_FORMAT', 'M d, Y h:i A');
define('DB_DATE_FORMAT', 'Y-m-d');
define('DB_DATETIME_FORMAT', 'Y-m-d H:i:s');

// Room Status Constants
define('ROOM_AVAILABLE', 'Available');
define('ROOM_OCCUPIED', 'Occupied');
define('ROOM_RESERVED', 'Reserved');
define('ROOM_MAINTENANCE', 'Maintenance');

// Reservation Status Constants
define('RESERVATION_PENDING', 'Pending');
define('RESERVATION_CONFIRMED', 'Confirmed');
define('RESERVATION_CHECKED_IN', 'Checked-In');
define('RESERVATION_CHECKED_OUT', 'Checked-Out');
define('RESERVATION_CANCELLED', 'Cancelled');

// Payment Status Constants
define('PAYMENT_PENDING', 'Pending');
define('PAYMENT_COMPLETED', 'Completed');
define('PAYMENT_REFUNDED', 'Refunded');

// User Roles (for future implementation)
define('ROLE_ADMIN', 'admin');
define('ROLE_MANAGER', 'manager');
define('ROLE_STAFF', 'staff');

// Error Messages
define('ERROR_UNAUTHORIZED', 'Unauthorized access. Please login.');
define('ERROR_DATABASE', 'Database operation failed. Please try again.');
define('ERROR_INVALID_INPUT', 'Invalid input provided.');
define('ERROR_FILE_UPLOAD', 'File upload failed. Please try again.');

// Success Messages
define('SUCCESS_CREATE', 'Record created successfully!');
define('SUCCESS_UPDATE', 'Record updated successfully!');
define('SUCCESS_DELETE', 'Record deleted successfully!');
define('SUCCESS_LOGIN', 'Login successful! Welcome back.');
define('SUCCESS_LOGOUT', 'You have been logged out successfully.');
?>