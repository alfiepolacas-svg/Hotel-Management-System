<?php
/**
 * Common Header
 * 
 * This file contains the HTML header and navigation
 * Include this at the top of every page after auth_check.php
 */

// Ensure constants are defined
if (!defined('ADMIN_ACCESS')) {
    header('HTTP/1.0 403 Forbidden');
    exit('Direct access not permitted');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?><?php echo APP_NAME; ?></title>
    
    <!-- External CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <!-- Import Inter font -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Flat Design System -->
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>css/flat-design-system.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>css/flat-sidebar.css">
    
    <!-- Global Animations -->
    <script src="<?php echo ASSETS_URL; ?>js/animations.js" defer></script>
    
    <!-- Legacy CSS (if needed) -->
    <?php if (isset($page_css)): ?>
        <?php foreach ($page_css as $css): ?>
            <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>css/<?php echo $css; ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- Favicon -->
    <link rel="icon" type="image/svg" href="<?php echo ASSETS_URL; ?>images/logo.svg">
    
    <!-- Additional Head Content -->
    <?php if (isset($additional_head)): ?>
        <?php echo $additional_head; ?>
    <?php endif; ?>
    
    <!-- Emergency Button Hover Fix -->
    <style>
        /* CRITICAL FIX: Force button text visibility on hover */
        .btn-outline:hover,
        a.btn-outline:hover,
        button.btn-outline:hover {
            background-color: #2563eb !important;
            color: #ffffff !important;
            border-color: #2563eb !important;
        }
        
        /* Ensure all button types maintain visible text */
        .btn:hover {
            opacity: 1 !important;
            visibility: visible !important;
        }
        
        .btn-primary:hover { color: #ffffff !important; }
        .btn-success:hover { color: #ffffff !important; }
        .btn-danger:hover { color: #ffffff !important; }
        .btn-warning:hover { color: #ffffff !important; }
        .btn-secondary:hover { color: #ffffff !important; }
        
        /* Fix for any button with icons */
        .btn:hover i,
        .btn:hover span {
            color: inherit !important;
            opacity: 1 !important;
        }
    </style>
</head>
<body>
    <!-- Include Sidebar -->
    <?php include INCLUDES_PATH . 'sidebar.php'; ?>
    
    <!-- Main Content Wrapper -->
    <main class="main-content">
        <!-- Top Header -->
        <div class="top-header">
            <div class="page-title">
                <h1><?php echo isset($page_title) ? $page_title : 'Dashboard'; ?></h1>
                <?php if (isset($page_subtitle)): ?>
                    <p><?php echo $page_subtitle; ?></p>
                <?php endif; ?>
            </div>
            <?php if (isset($header_actions)): ?>
                <div class="header-actions">
                    <?php echo $header_actions; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Display Messages -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_SESSION['success_message'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="error">
                <ul>
                    <li><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($_SESSION['error_message'], ENT_QUOTES, 'UTF-8'); ?></li>
                </ul>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>
        
        <!-- Page Content Starts Here -->