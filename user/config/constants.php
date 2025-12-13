<?php
/**
 * User Side Constants Configuration
 * 
 * Define all constants used throughout the user interface
 */

// Prevent direct access
if (!defined('USER_ACCESS')) {
    header('HTTP/1.0 403 Forbidden');
    exit('Direct access not permitted');
}

// Environment
define('ENVIRONMENT', 'development'); // 'development' or 'production'

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'hotel_management_system');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Site Information
define('SITE_NAME', 'Grand Hotel');
define('SITE_TAGLINE', 'Your Comfort is Our Priority');
define('SITE_EMAIL', 'info@grandhotel.com');
define('SITE_PHONE', '+1 (555) 123-4567');
define('SITE_ADDRESS', '123 Hotel Street, City, State 12345');

// URL Configuration
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$base_path = '/3rd requirements/user/';

define('BASE_URL', $protocol . '://' . $host . $base_path);
define('ASSETS_URL', BASE_URL . 'assets/');
define('CSS_URL', ASSETS_URL . 'css/');
define('JS_URL', ASSETS_URL . 'js/');
define('IMAGES_URL', ASSETS_URL . 'images/');

// Path Configuration
define('ROOT_PATH', dirname(dirname(__FILE__)) . '/');
define('CONFIG_PATH', ROOT_PATH . 'config/');
define('INCLUDES_PATH', ROOT_PATH . 'includes/');
define('ASSETS_PATH', ROOT_PATH . 'assets/');
define('UPLOADS_PATH', ROOT_PATH . 'uploads/');

// Session Configuration
define('SESSION_NAME', 'hotel_guest_session');
define('SESSION_LIFETIME', 86400); // 24 hours

// Pagination
define('ROOMS_PER_PAGE', 12);
define('BOOKINGS_PER_PAGE', 10);

// Booking Configuration
define('MIN_BOOKING_DAYS', 1);
define('MAX_BOOKING_DAYS', 30);
define('ADVANCE_BOOKING_DAYS', 180); // How far in advance guests can book

// Payment Configuration
define('CURRENCY', '₱');
define('TAX_RATE', 0.12); // 12% tax
define('SERVICE_CHARGE', 0.10); // 10% service charge

// Image Upload Configuration
define('MAX_FILE_SIZE', 5242880); // 5MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'webp']);

// Email Configuration
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-app-password');
define('SMTP_FROM_NAME', SITE_NAME);
define('SMTP_FROM_EMAIL', SITE_EMAIL);

// Security
define('CSRF_TOKEN_LIFETIME', 3600); // 1 hour
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 1800); // 30 minutes

// Social Media
define('FACEBOOK_URL', 'https://facebook.com/grandhotel');
define('TWITTER_URL', 'https://twitter.com/grandhotel');
define('INSTAGRAM_URL', 'https://instagram.com/grandhotel');

// Google Maps API (for location)
define('GOOGLE_MAPS_API_KEY', 'your-google-maps-api-key');

// Development/Debug
if (ENVIRONMENT === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Timezone
date_default_timezone_set('Asia/Manila');
?>