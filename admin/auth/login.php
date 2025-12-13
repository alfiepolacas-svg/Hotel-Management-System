<?php
/**
 * Admin Login Page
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
$email = '';

// Check for registration success message
if (isset($_SESSION['registration_success'])) {
    $success = $_SESSION['registration_success'];
    unset($_SESSION['registration_success']);
}

// Check for expired session message
if (isset($_GET['expired']) && $_GET['expired'] == 1) {
    $errors[] = "Your session has expired. Please login again.";
}

// Check for logout message
if (isset($_GET['logout']) && $_GET['logout'] == 'success') {
    $success = "You have been logged out successfully.";
}

// Process login form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get and sanitize inputs
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember_me = isset($_POST['remember_me']);
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    // Verify CSRF token
    if (!verifyCSRFToken($csrf_token)) {
        $errors[] = "Invalid form submission. Please try again.";
    }
    
    // Validate inputs
    if (empty($email)) {
        $errors[] = "Email is required.";
    } elseif (!validateEmail($email)) {
        $errors[] = "Invalid email format.";
    }
    
    if (empty($password)) {
        $errors[] = "Password is required.";
    }
    
    // Process login if no errors
    if (empty($errors)) {
        // Check user credentials with new fields (no gender)
        $stmt = $conn->prepare("SELECT id, username, first_name, last_name, email, phone, password, role, profile_picture FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Verify password
            if (password_verify($password, $user['password'])) {
                // Regenerate session ID for security
                session_regenerate_id(true);
                
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['last_name'] = $user['last_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['phone'] = $user['phone'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['profile_picture'] = $user['profile_picture'];
                $_SESSION['last_activity'] = time();
                $_SESSION['last_regeneration'] = time();
                
                // Handle remember me
                if ($remember_me) {
                    // Set cookie for 30 days
                    $cookie_value = base64_encode($user['id'] . ':' . $user['email']);
                    setcookie('remember_me', $cookie_value, time() + (30 * 24 * 60 * 60), '/');
                }
                
                // Check for redirect URL
                $redirect_url = $_SESSION['redirect_after_login'] ?? MODULES_URL . "dashboard/";
                unset($_SESSION['redirect_after_login']);
                
                // Redirect to dashboard or requested page
                header("Location: " . $redirect_url);
                exit();
            } else {
                $errors[] = "Invalid email or password.";
            }
        } else {
            $errors[] = "Invalid email or password.";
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
    <title>Admin Login - <?php echo APP_NAME; ?></title>
    <link rel="icon" type="image/svg" href="logo.svg">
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
            transition: opacity 0.5s ease-in-out;
        }
        
        body.page-loaded {
            opacity: 1;
        }
        
        body.page-transition {
            opacity: 0;
            transform: translateX(-20px);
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
            display: flex;
            margin-top: 64px;
        }
        
        /* Hero Section (Left Side) */
        .hero-section {
            flex: 1;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            padding: 80px 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        
        .hero-section::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px);
            background-size: 50px 50px;
            animation: move 20s linear infinite;
        }
        
        @keyframes move {
            0% { transform: translate(0, 0); }
            100% { transform: translate(50px, 50px); }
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
        
        .hero-section {
            animation: slideInFromLeft 0.8s ease-out;
        }
        
        .form-section {
            animation: slideInFromRight 0.8s ease-out;
        }
        
        .hero-content {
            max-width: 500px;
            color: var(--white);
            position: relative;
            z-index: 1;
        }
        
        .hero-content h2 {
            font-size: 48px;
            font-weight: 700;
            margin-bottom: 24px;
            line-height: 1.2;
        }
        
        .hero-content p {
            font-size: 20px;
            opacity: 0.9;
            margin-bottom: 32px;
            line-height: 1.6;
        }
        
        .feature-list {
            list-style: none;
        }
        
        .feature-list li {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
            font-size: 18px;
        }
        
        .feature-list i {
            font-size: 20px;
            opacity: 0.9;
        }
        
        /* Login Form Section (Right Side) */
        .form-section {
            flex: 1;
            background: var(--white);
            padding: 80px 60px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .form-container {
            width: 100%;
            max-width: 400px;
        }
        
        .form-header {
            text-align: center;
            margin-bottom: 48px;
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
        
        .form-group {
            margin-bottom: 24px;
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
        
        .form-check {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
        }
        
        .form-check-input {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .form-check-input input[type="checkbox"] {
            width: 18px;
            height: 18px;
            border: 2px solid var(--border-color);
            border-radius: 4px;
            cursor: pointer;
        }
        
        .form-check-input label {
            margin: 0;
            color: var(--text-dark);
            font-size: 14px;
            cursor: pointer;
            user-select: none;
        }
        
        .forgot-password {
            color: var(--primary-color);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .forgot-password:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }
        
        .btn {
            width: 100%;
            padding: 12px 24px;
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
        
        .alert-success {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: var(--success-color);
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
            margin: 32px 0;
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
        }
        
        .footer p {
            color: var(--text-light);
            font-size: 14px;
        }
        
        /* Responsive */
        @media (max-width: 1024px) {
            .hero-section {
                display: none;
            }
            
            .form-section {
                padding: 60px 40px;
            }
        }
        
        @media (max-width: 640px) {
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
                padding: 40px 20px;
            }
            
            .form-header h3 {
                font-size: 28px;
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
        <!-- Hero Section -->
        <div class="hero-section">
            <div class="hero-content">
                <h2>Welcome to Hotel Manager Pro</h2>
                <p>Streamline your hotel operations with our comprehensive management system</p>
                <ul class="feature-list">
                    <li>
                        <i class="fas fa-check-circle"></i>
                        Real-time room availability tracking
                    </li>
                    <li>
                        <i class="fas fa-check-circle"></i>
                        Automated reservation management
                    </li>
                    <li>
                        <i class="fas fa-check-circle"></i>
                        Integrated payment processing
                    </li>
                    <li>
                        <i class="fas fa-check-circle"></i>
                        Comprehensive reporting dashboard
                    </li>
                </ul>
            </div>
        </div>
        
        <!-- Login Form Section -->
        <div class="form-section">
            <div class="form-container">
                <div class="form-header">
                    <h3>Sign In</h3>
                    <p>Enter your credentials to access your account</p>
                </div>
                
                <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle alert-icon"></i>
                    <div class="alert-content">
                        <?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                </div>
                <?php endif; ?>
                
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
                
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            class="form-control"
                            value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>"
                            placeholder="Enter your email"
                            required
                            autofocus
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="form-control"
                            placeholder="Enter your password"
                            required
                        >
                    </div>
                    
                    <div class="form-check">
                        <div class="form-check-input">
                            <input type="checkbox" id="remember_me" name="remember_me">
                            <label for="remember_me">Remember me</label>
                        </div>
                        <a href="#" class="forgot-password">Forgot password?</a>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-sign-in-alt"></i>
                        Sign In
                    </button>
                </form>
                
                <div class="divider">
                    <span>or</span>
                </div>
                
                <div class="form-footer">
                    <p>
                        Don't have an account? 
                        <a href="register.php">Sign up</a>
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
        // Auto-focus email field
        window.onload = function() {
            document.getElementById('email').focus();
            
            // Add page transition animation
            document.body.classList.add('page-loaded');
        };
        
        // Add transition when clicking registration link
        document.querySelector('a[href="register.php"]').addEventListener('click', function(e) {
            e.preventDefault();
            document.body.classList.add('page-transition');
            setTimeout(() => {
                window.location.href = this.href;
            }, 300);
        });
    </script>
</body>
</html>