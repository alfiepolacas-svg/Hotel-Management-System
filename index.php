<?php
/**
 * Hotel Management System - Root Index
 * 
 * Main entry point with navigation to different system components
 */

// Check if user wants admin access
if (isset($_GET['admin'])) {
    header("Location: admin/");
    exit();
}

// Default: redirect to user/guest interface
header("Location: user/");
exit();
?>