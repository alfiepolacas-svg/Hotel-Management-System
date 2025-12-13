<?php
/**
 * Admin Registration Page
 * 
 * Professional Website Layout Design
 */

// Define admin access constant
define('ADMIN_ACCESS', true);

// Load configuration
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

// Start session
session_name(SESSION_NAME);
session_start();

// Check if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: " . MODULES_URL . "dashboard/");
    exit();
}

$errors = [];
$success = '';
$username = $email = $first_name = $last_name = $phone = $role = '';

// Process registration form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get and sanitize inputs
    $username = sanitize($_POST['username'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $first_name = sanitize($_POST['first_name'] ?? '');
    $last_name = sanitize($_POST['last_name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $role = sanitize($_POST['role'] ?? '');
    $terms = isset($_POST['terms']) ? 1 : 0;
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    // Verify CSRF token
    if (!verifyCSRFToken($csrf_token)) {
        $errors[] = "Invalid form submission. Please try again.";
    }
    
    // Validate inputs
    if (empty($username)) {
        $errors[] = "Username is required.";
    } elseif (strlen($username) < 3) {
        $errors[] = "Username must be at least 3 characters long.";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required.";
    } elseif (!validateEmail($email)) {
        $errors[] = "Invalid email format.";
    }
    
    if (empty($password)) {
        $errors[] = "Password is required.";
    } elseif (strlen($password) < PASSWORD_MIN_LENGTH) {
        $errors[] = "Password must be at least " . PASSWORD_MIN_LENGTH . " characters long.";
    }
    
    if (empty($confirm_password)) {
        $errors[] = "Please confirm your password.";
    } elseif ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }
    
    if (empty($first_name)) {
        $errors[] = "First name is required.";
    }
    
    if (empty($last_name)) {
        $errors[] = "Last name is required.";
    }
    
    if (empty($phone)) {
        $errors[] = "Phone number is required.";
    } elseif (!preg_match('/^[0-9+\-\s()]+$/', $phone)) {
        $errors[] = "Invalid phone number format.";
    }
    
    if (empty($role)) {
        $errors[] = "Please select a role.";
    } elseif (!in_array($role, ['admin', 'manager', 'staff'])) {
        $errors[] = "Invalid role selected.";
    }
    
    if (!$terms) {
        $errors[] = "You must agree to the terms and conditions.";
    }
    
    // Process registration if no errors
    if (empty($errors)) {
        // Check if username or email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $errors[] = "Username or email already exists.";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert new user with all fields (no gender)
            $stmt = $conn->prepare("INSERT INTO users (username, first_name, last_name, email, phone, password, role, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->bind_param("sssssss", $username, $first_name, $last_name, $email, $phone, $hashed_password, $role);
            
            if ($stmt->execute()) {
                // Set success message in session
                $_SESSION['registration_success'] = "Registration successful! Please login with your credentials.";
                
                // Redirect to login page
                header("Location: login.php");
                exit();
            } else {
                $errors[] = "Registration failed. Please try again.";
            }
        }
        
        $stmt->close();
    }
}

// Generate CSRF token
$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Registration - <?php echo APP_NAME; ?></title>
    <link rel="icon" type="image/svg" href="<?php echo ASSETS_URL; ?>images/logo.svg">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary-color: #2563eb;
            --primary-dark: #1d4ed8;
            --secondary-color: #64748b;
            --success-color: #22c55e;
            --danger-color: #ef4444;
            --warning-color: #f59e0b;
            --info-color: #3b82f6;
            --light-bg: #f8fafc;
            --white: #ffffff;
            --text-dark: #1e293b;
            --text-light: #64748b;
            --border-color: #e2e8f0;
            --shadow: 0 1px 3px 0 rgb(0 0 0 / 0.1), 0 1px 2px -1px rgb(0 0 0 / 0.1);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--light-bg);
            color: var(--text-dark);
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            opacity: 0;
            transition: opacity 0.5s ease-in-out, transform 0.5s ease-in-out;
        }
        
        body.page-loaded {
            opacity: 1;
        }
        
        body.page-transition {
            opacity: 0;
            transform: translateX(20px);
        }
        
        /* Navigation Bar */
        .navbar {
            background: var(--white);
            border-bottom: 1px solid var(--border-color);
            padding: 0;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 100;
            box-shadow: var(--shadow);
        }
        
        .nav-container {
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 64px;
        }
        
        .nav-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: var(--text-dark);
        }
        
        .nav-brand i {
            font-size: 28px;
            color: var(--primary-color);
        }
        
        .nav-brand h1 {
            font-size: 24px;
            font-weight: 700;
            color: var(--text-dark);
        }
        
        .nav-links {
            display: flex;
            align-items: center;
            gap: 32px;
        }
        
        .nav-link {
            color: var(--text-light);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
        }
        
        .nav-link:hover {
            color: var(--primary-color);
        }
        
        /* Main Content */
        .main-container {
            flex: 1;
            margin-top: 64px;
            padding: 60px 24px;
        }
        
        .register-container {
            max-width: 1280px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 80px;
            align-items: center;
        }
        
        /* Animations */
        @keyframes slideInFromLeft {
            from {
                opacity: 0;
                transform: translateX(-30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        @keyframes slideInFromRight {
            from {
                opacity: 0;
                transform: translateX(30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Info Section (Left Side) */
        .info-section {
            padding: 40px;
            animation: slideInFromLeft 0.8s ease-out;
        }
        
        .info-section h2 {
            font-size: 48px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 24px;
            line-height: 1.2;
        }
        
        .info-section .highlight {
            color: var(--primary-color);
        }
        
        .info-section p {
            font-size: 20px;
            color: var(--text-light);
            margin-bottom: 40px;
            line-height: 1.6;
        }
        
        .benefit-list {
            list-style: none;
            display: grid;
            gap: 24px;
        }
        
        .benefit-item {
            display: flex;
            gap: 16px;
            opacity: 0;
            animation: fadeInUp 0.8s ease-out forwards;
        }
        
        .benefit-item:nth-child(1) { animation-delay: 0.2s; }
        .benefit-item:nth-child(2) { animation-delay: 0.3s; }
        .benefit-item:nth-child(3) { animation-delay: 0.4s; }
        .benefit-item:nth-child(4) { animation-delay: 0.5s; }
        
        .benefit-icon {
            flex-shrink: 0;
            width: 48px;
            height: 48px;
            background: var(--primary-color);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-size: 24px;
        }
        
        .benefit-content h3 {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 4px;
        }
        
        .benefit-content p {
            font-size: 14px;
            color: var(--text-light);
            margin: 0;
        }
        
        /* Form Section (Right Side) */
        .form-section {
            background: var(--white);
            border-radius: 12px;
            padding: 48px;
            box-shadow: var(--shadow-lg);
            animation: slideInFromRight 0.8s ease-out;
        }
        
        .form-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .form-header h3 {
            font-size: 32px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 12px;
        }
        
        .form-header p {
            color: var(--text-light);
            font-size: 16px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group.full-width {
            grid-column: span 2;
        }
        
        .form-group label {
            display: block;
            font-weight: 500;
            margin-bottom: 8px;
            color: var(--text-dark);
            font-size: 14px;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: 16px;
            font-family: inherit;
            transition: all 0.3s ease;
            background: var(--white);
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }
        
        .form-control:hover {
            border-color: #cbd5e1;
        }
        
        .radio-group {
            display: flex;
            gap: 24px;
            margin-top: 8px;
        }
        
        .radio-item {
            display: flex;
            align-items: center;
            cursor: pointer;
        }
        
        .radio-item input[type="radio"] {
            position: absolute;
            opacity: 0;
        }
        
        .radio-item label {
            display: flex;
            align-items: center;
            cursor: pointer;
            margin: 0;
            font-weight: 400;
            color: var(--text-dark);
            padding-left: 28px;
            position: relative;
        }
        
        .radio-item label::before {
            content: '';
            position: absolute;
            left: 0;
            width: 20px;
            height: 20px;
            border: 2px solid var(--border-color);
            border-radius: 50%;
            transition: all 0.3s ease;
        }
        
        .radio-item input[type="radio"]:checked + label::before {
            border-color: var(--primary-color);
            background: var(--primary-color);
            box-shadow: inset 0 0 0 4px var(--white);
        }
        
        .radio-item:hover label::before {
            border-color: var(--primary-color);
        }
        
        /* Checkbox Styles */
        .checkbox-group {
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: 20px;
            height: 20px;
            flex-shrink: 0;
            margin-top: 2px;
            border: 2px solid var(--border-color);
            border-radius: 4px;
            cursor: pointer;
            accent-color: var(--primary-color);
        }
        
        .checkbox-group label {
            margin: 0;
            font-weight: 400;
            color: var(--text-dark);
            font-size: 14px;
            line-height: 1.5;
        }
        
        .checkbox-group label a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
        }
        
        .checkbox-group label a:hover {
            text-decoration: underline;
        }
        
        /* Select dropdown styling to match input fields */
        select.form-control {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23333' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 16px center;
            padding-right: 40px;
        }
        
        .password-strength {
            margin-top: 8px;
            font-size: 12px;
            color: var(--text-light);
        }
        
        .btn {
            width: 100%;
            padding: 14px 24px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-family: inherit;
            margin-top: 32px;
        }
        
        .btn-primary {
            background: var(--primary-color);
            color: var(--white);
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-1px);
            box-shadow: var(--shadow-md);
        }
        
        .btn-primary:active {
            transform: translateY(0);
            box-shadow: var(--shadow);
        }
        
        .alert {
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 24px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            animation: slideDown 0.3s ease;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .alert-danger {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: var(--danger-color);
        }
        
        .alert-icon {
            font-size: 20px;
            flex-shrink: 0;
        }
        
        .alert-content {
            flex: 1;
        }
        
        .alert ul {
            margin: 0;
            padding-left: 20px;
        }
        
        .alert li {
            font-size: 14px;
            line-height: 1.5;
        }
        
        .divider {
            text-align: center;
            margin: 24px 0;
            position: relative;
        }
        
        .divider::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: var(--border-color);
        }
        
        .divider span {
            background: var(--white);
            padding: 0 16px;
            position: relative;
            color: var(--text-light);
            font-size: 14px;
        }
        
        .form-footer {
            text-align: center;
            margin-top: 24px;
        }
        
        .form-footer p {
            color: var(--text-light);
            font-size: 14px;
        }
        
        .form-footer a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .form-footer a:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }
        
        /* Footer */
        .footer {
            background: var(--white);
            border-top: 1px solid var(--border-color);
            padding: 24px 0;
            text-align: center;
            margin-top: 80px;
        }
        
        .footer p {
            color: var(--text-light);
            font-size: 14px;
        }
        
        /* Responsive */
        @media (max-width: 1024px) {
            .register-container {
                grid-template-columns: 1fr;
                gap: 40px;
            }
            
            .info-section {
                padding: 0;
                text-align: center;
            }
            
            .info-section h2 {
                font-size: 36px;
            }
            
            .benefit-list {
                max-width: 600px;
                margin: 0 auto;
            }
        }
        
        @media (max-width: 640px) {
            .main-container {
                padding: 40px 16px;
            }
            
            .nav-container {
                padding: 0 16px;
            }
            
            .nav-brand h1 {
                font-size: 20px;
            }
            
            .nav-links {
                gap: 16px;
            }
            
            .form-section {
                padding: 32px 24px;
            }
            
            .form-header h3 {
                font-size: 28px;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .form-group.full-width {
                grid-column: span 1;
            }
            
            .info-section h2 {
                font-size: 32px;
            }
            
            .info-section p {
                font-size: 18px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="#" class="nav-brand">
                <img src="<?php echo ASSETS_URL; ?>images/logo.svg" alt="Hotel Manager Logo" style="width: 32px; height: 32px; object-fit: contain;">
                <h1>Hotel Manager</h1>
            </a>
            <div class="nav-links">
                <a href="#" class="nav-link">Features</a>
                <a href="#" class="nav-link">About</a>
                <a href="#" class="nav-link">Contact</a>
            </div>
        </div>
    </nav>
    
    <!-- Main Content -->
    <div class="main-container">
        <div class="register-container">
            <!-- Info Section -->
            <div class="info-section">
                <h2>Join <span class="highlight">Hotel Manager Pro</span> Today</h2>
                <p>Create your admin account and unlock powerful hotel management features</p>
                
                <ul class="benefit-list">
                    <li class="benefit-item">
                        <div class="benefit-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="benefit-content">
                            <h3>Real-time Analytics</h3>
                            <p>Track occupancy rates, revenue, and performance metrics instantly</p>
                        </div>
                    </li>
                    <li class="benefit-item">
                        <div class="benefit-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="benefit-content">
                            <h3>Guest Management</h3>
                            <p>Maintain comprehensive guest profiles and booking history</p>
                        </div>
                    </li>
                    <li class="benefit-item">
                        <div class="benefit-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <div class="benefit-content">
                            <h3>Secure Platform</h3>
                            <p>Enterprise-grade security with encrypted data and secure payments</p>
                        </div>
                    </li>
                    <li class="benefit-item">
                        <div class="benefit-icon">
                            <i class="fas fa-mobile-alt"></i>
                        </div>
                        <div class="benefit-content">
                            <h3>Access Anywhere</h3>
                            <p>Manage your hotel from any device, anytime, anywhere</p>
                        </div>
                    </li>
                </ul>
            </div>
            
            <!-- Form Section -->
            <div class="form-section">
                <div class="form-header">
                    <h3>Create Account</h3>
                    <p>Fill in your details to get started</p>
                </div>
                
                <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle alert-icon"></i>
                    <div class="alert-content">
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
                <?php endif; ?>
                
                <form method="POST" action="" autocomplete="off">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="first_name">First Name</label>
                            <input 
                                type="text" 
                                id="first_name" 
                                name="first_name" 
                                class="form-control"
                                value="<?php echo htmlspecialchars($first_name, ENT_QUOTES, 'UTF-8'); ?>"
                                placeholder="John"
                                required
                                autocomplete="given-name"
                            >
                        </div>
                        
                        <div class="form-group">
                            <label for="last_name">Last Name</label>
                            <input 
                                type="text" 
                                id="last_name" 
                                name="last_name" 
                                class="form-control"
                                value="<?php echo htmlspecialchars($last_name, ENT_QUOTES, 'UTF-8'); ?>"
                                placeholder="Doe"
                                required
                                autocomplete="family-name"
                            >
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input 
                            type="text" 
                            id="username" 
                            name="username" 
                            class="form-control"
                            value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>"
                            placeholder="Choose a username"
                            required
                            autocomplete="off"
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            class="form-control"
                            value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>"
                            placeholder="admin@example.com"
                            required
                            autocomplete="email"
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input 
                            type="tel" 
                            id="phone" 
                            name="phone" 
                            class="form-control"
                            value="<?php echo htmlspecialchars($phone, ENT_QUOTES, 'UTF-8'); ?>"
                            placeholder="+63 912 345 6789"
                            required
                            autocomplete="tel"
                        >
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="password">Password</label>
                            <input 
                                type="password" 
                                id="password" 
                                name="password" 
                                class="form-control"
                                placeholder="Create a password"
                                required
                                autocomplete="new-password"
                            >
                            <div class="password-strength">
                                Must be at least <?php echo PASSWORD_MIN_LENGTH; ?> characters
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Confirm Password</label>
                            <input 
                                type="password" 
                                id="confirm_password" 
                                name="confirm_password" 
                                class="form-control"
                                placeholder="Confirm password"
                                required
                                autocomplete="new-password"
                            >
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="role">Role</label>
                        <select 
                            id="role" 
                            name="role" 
                            class="form-control"
                            required
                        >
                            <option value="">Select a role</option>
                            <option value="admin" <?php echo ($role == 'admin') ? 'selected' : ''; ?>>Administrator</option>
                            <option value="manager" <?php echo ($role == 'manager') ? 'selected' : ''; ?>>Manager</option>
                            <option value="staff" <?php echo ($role == 'staff') ? 'selected' : ''; ?>>Staff</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <div class="checkbox-group">
                            <input 
                                type="checkbox" 
                                id="terms" 
                                name="terms" 
                                value="1"
                                required
                            >
                            <label for="terms">
                                I agree to the <a href="#" onclick="showTerms(event)">Terms and Conditions</a> and <a href="#" onclick="showPrivacy(event)">Privacy Policy</a>
                            </label>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-user-plus"></i>
                        Create Account
                    </button>
                </form>
                
                <div class="divider">
                    <span>or</span>
                </div>
                
                <div class="form-footer">
                    <p>
                        Already have an account? 
                        <a href="login.php">Sign in</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Footer -->
    <footer class="footer">
        <p>&copy; 2024 Hotel Management System. All rights reserved.</p>
    </footer>
    
    <script>
        // Page load animation
        window.onload = function() {
            document.body.classList.add('page-loaded');
        };
        
        // Add transition when clicking login link
        document.querySelector('a[href="login.php"]').addEventListener('click', function(e) {
            e.preventDefault();
            document.body.classList.add('page-transition');
            setTimeout(() => {
                window.location.href = this.href;
            }, 300);
        });
        
        // Password strength indicator
        document.getElementById('password').addEventListener('input', function(e) {
            const password = e.target.value;
            const strengthElement = document.querySelector('.password-strength');
            
            if (password.length >= <?php echo PASSWORD_MIN_LENGTH; ?>) {
                strengthElement.style.color = 'var(--success-color)';
                strengthElement.innerHTML = '<i class="fas fa-check-circle"></i> Password strength: Good';
            } else {
                strengthElement.style.color = 'var(--text-light)';
                strengthElement.innerHTML = 'Must be at least <?php echo PASSWORD_MIN_LENGTH; ?> characters';
            }
        });
        
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match. Please try again.');
                document.getElementById('confirm_password').focus();
            }
        });
        
        // Show Terms and Conditions
        function showTerms(e) {
            e.preventDefault();
            alert('Terms and Conditions:\n\n' +
                  '1. By registering, you agree to use this system responsibly.\n' +
                  '2. You will maintain the confidentiality of guest information.\n' +
                  '3. You will not share your login credentials with others.\n' +
                  '4. You agree to comply with all applicable data protection laws.\n' +
                  '5. The hotel reserves the right to terminate access for misuse.\n\n' +
                  'For full terms, please contact the hotel administration.');
        }
        
        // Show Privacy Policy
        function showPrivacy(e) {
            e.preventDefault();
            alert('Privacy Policy:\n\n' +
                  '1. We collect only necessary information for hotel operations.\n' +
                  '2. Guest data is encrypted and securely stored.\n' +
                  '3. We do not share data with third parties without consent.\n' +
                  '4. You have the right to access and correct your information.\n' +
                  '5. We comply with all data protection regulations.\n\n' +
                  'For full privacy policy, please contact the hotel administration.');
        }
    </script>
</body>
</html>