<?php
/**
 * Database Connection for User Side
 * 
 * Establishes database connection using MySQLi
 */

// Prevent direct access
if (!defined('USER_ACCESS')) {
    header('HTTP/1.0 403 Forbidden');
    exit('Direct access not permitted');
}

// Create database connection
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Check connection
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    // Set charset
    if (!$conn->set_charset(DB_CHARSET)) {
        throw new Exception("Error loading character set " . DB_CHARSET . ": " . $conn->error);
    }
    
    // Set timezone for MySQL
    $conn->query("SET time_zone = '+08:00'");
    
} catch (Exception $e) {
    // Log error in production
    if (ENVIRONMENT === 'production') {
        error_log($e->getMessage());
        die("We're experiencing technical difficulties. Please try again later.");
    } else {
        // Show detailed error in development
        die("Database Connection Error: " . $e->getMessage());
    }
}

/**
 * Database helper functions
 */

/**
 * Escape string for safe SQL queries
 * @param string $str
 * @return string
 */
function db_escape($str) {
    global $conn;
    return $conn->real_escape_string($str);
}

/**
 * Get last insert ID
 * @return int
 */
function db_insert_id() {
    global $conn;
    return $conn->insert_id;
}

/**
 * Get number of affected rows
 * @return int
 */
function db_affected_rows() {
    global $conn;
    return $conn->affected_rows;
}

/**
 * Get last error
 * @return string
 */
function db_error() {
    global $conn;
    return $conn->error;
}

/**
 * Begin transaction
 */
function db_begin_transaction() {
    global $conn;
    $conn->begin_transaction();
}

/**
 * Commit transaction
 */
function db_commit() {
    global $conn;
    $conn->commit();
}

/**
 * Rollback transaction
 */
function db_rollback() {
    global $conn;
    $conn->rollback();
}

/**
 * Close database connection (optional - PHP will close automatically)
 */
function db_close() {
    global $conn;
    $conn->close();
}
?>