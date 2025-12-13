<?php
/**
 * Backup Download Handler
 * 
 * Secure backup file download with authentication
 */

// Define admin access constant
define('ADMIN_ACCESS', true);

// Load configuration
require_once 'config/constants.php';
require_once 'config/database.php';
require_once 'includes/auth_check.php';

// Get the requested file
$filename = $_GET['file'] ?? '';

if (empty($filename)) {
    http_response_code(400);
    die('No file specified');
}

// Sanitize filename
$filename = basename($filename);
$backup_dir = dirname(__DIR__) . '/backups/';
$file_path = $backup_dir . $filename;

// Validate file exists and is a SQL backup
if (!file_exists($file_path) || !is_file($file_path)) {
    http_response_code(404);
    die('File not found');
}

// Check file extension
if (pathinfo($filename, PATHINFO_EXTENSION) !== 'sql') {
    http_response_code(403);
    die('Invalid file type');
}

// Get file info
$file_size = filesize($file_path);
$file_time = filemtime($file_path);

// Set headers for file download
header('Content-Type: application/sql');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . $file_size);
header('Cache-Control: no-cache, must-revalidate');
header('Pragma: no-cache');
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $file_time) . ' GMT');

// Output file
if ($file_size > 10 * 1024 * 1024) {
    // For large files, read in chunks
    $file_handle = fopen($file_path, 'rb');
    
    if ($file_handle) {
        while (!feof($file_handle)) {
            echo fread($file_handle, 8192);
            flush();
        }
        fclose($file_handle);
    }
} else {
    // For smaller files, output directly
    readfile($file_path);
}

exit();
?>