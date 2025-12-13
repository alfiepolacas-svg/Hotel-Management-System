<?php
/**
 * Common Header for User Side
 * 
 * Includes navigation, meta tags, and common CSS/JS
 */

// Ensure constants are defined
if (!defined('USER_ACCESS')) {
    header('HTTP/1.0 403 Forbidden');
    exit('Direct access not permitted');
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Check if user is logged in
$is_logged_in = isset($_SESSION['guest_id']);
$guest_name = $_SESSION['guest_name'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    
    <!-- SEO Meta Tags -->
    <title><?php echo isset($page_title) ? $page_title . ' - ' . SITE_NAME : SITE_NAME; ?></title>
    <meta name="description" content="<?php echo isset($page_description) ? $page_description : SITE_TAGLINE; ?>">
    <meta name="keywords" content="hotel, accommodation, luxury, rooms, booking, <?php echo SITE_NAME; ?>">
    <meta name="author" content="<?php echo SITE_NAME; ?>">
    
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo BASE_URL; ?>">
    <meta property="og:title" content="<?php echo isset($page_title) ? $page_title : SITE_NAME; ?>">
    <meta property="og:description" content="<?php echo isset($page_description) ? $page_description : SITE_TAGLINE; ?>">
    <meta property="og:image" content="<?php echo IMAGES_URL; ?>hotel-og-image.jpg">
    
    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="<?php echo BASE_URL; ?>">
    <meta property="twitter:title" content="<?php echo isset($page_title) ? $page_title : SITE_NAME; ?>">
    <meta property="twitter:description" content="<?php echo isset($page_description) ? $page_description : SITE_TAGLINE; ?>">
    <meta property="twitter:image" content="<?php echo IMAGES_URL; ?>hotel-og-image.jpg">
    
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="<?php echo BASE_URL; ?>../admin/assets/images/logo.svg">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <!-- Main CSS -->
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>style.css">
    
    <!-- Page Specific CSS -->
    <?php if (isset($page_css) && is_array($page_css)): ?>
        <?php foreach ($page_css as $css): ?>
            <link rel="stylesheet" href="<?php echo CSS_URL . $css; ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- Additional Head Content -->
    <?php if (isset($additional_head)) echo $additional_head; ?>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <div class="nav-wrapper">
                <!-- Logo -->
                <a href="<?php echo BASE_URL; ?>" class="nav-logo">
                    <img src="<?php echo BASE_URL; ?>../admin/assets/images/logo.svg" alt="<?php echo SITE_NAME; ?>" height="40">
                    <span><?php echo SITE_NAME; ?></span>
                </a>
                
                <!-- Mobile Menu Toggle -->
                <button class="nav-toggle" id="navToggle">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
                
                <!-- Navigation Menu -->
                <ul class="nav-menu" id="navMenu">
                    <li class="nav-item">
                        <a href="<?php echo BASE_URL; ?>" class="nav-link <?php echo ($active_page ?? '') === 'home' ? 'active' : ''; ?>">
                            <i class="fas fa-home"></i> Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?php echo BASE_URL; ?>rooms/" class="nav-link <?php echo ($active_page ?? '') === 'rooms' ? 'active' : ''; ?>">
                            <i class="fas fa-bed"></i> Rooms
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?php echo BASE_URL; ?>pages/facilities.php" class="nav-link <?php echo ($active_page ?? '') === 'facilities' ? 'active' : ''; ?>">
                            <i class="fas fa-swimming-pool"></i> Facilities
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?php echo BASE_URL; ?>pages/about.php" class="nav-link <?php echo ($active_page ?? '') === 'about' ? 'active' : ''; ?>">
                            <i class="fas fa-info-circle"></i> About
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?php echo BASE_URL; ?>pages/contact.php" class="nav-link <?php echo ($active_page ?? '') === 'contact' ? 'active' : ''; ?>">
                            <i class="fas fa-envelope"></i> Contact
                        </a>
                    </li>
                    
                    <?php if ($is_logged_in): ?>
                        <!-- Logged In Menu -->
                        <li class="nav-item dropdown">
                            <a href="#" class="nav-link dropdown-toggle" data-toggle="dropdown">
                                <i class="fas fa-user"></i> <?php echo htmlspecialchars($guest_name); ?>
                            </a>
                            <ul class="dropdown-menu">
                                <li><a href="<?php echo BASE_URL; ?>account/dashboard.php" class="dropdown-link">
                                    <i class="fas fa-tachometer-alt"></i> Dashboard
                                </a></li>
                                <li><a href="<?php echo BASE_URL; ?>account/reservations.php" class="dropdown-link">
                                    <i class="fas fa-calendar-check"></i> My Reservations
                                </a></li>
                                <li><a href="<?php echo BASE_URL; ?>account/profile.php" class="dropdown-link">
                                    <i class="fas fa-user-edit"></i> Profile
                                </a></li>
                                <li class="dropdown-divider"></li>
                                <li><a href="<?php echo BASE_URL; ?>auth/logout.php" class="dropdown-link">
                                    <i class="fas fa-sign-out-alt"></i> Logout
                                </a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <!-- Guest Menu -->
                        <li class="nav-item">
                            <a href="<?php echo BASE_URL; ?>auth/login.php" class="nav-link <?php echo ($active_page ?? '') === 'login' ? 'active' : ''; ?>">
                                <i class="fas fa-sign-in-alt"></i> Login
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="<?php echo BASE_URL; ?>auth/register.php" class="nav-link btn-cta">
                                <i class="fas fa-user-plus"></i> Register
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    
    <!-- Main Content -->
    <main class="main-content">