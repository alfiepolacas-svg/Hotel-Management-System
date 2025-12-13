<?php
/**
 * Guest Login Page
 * 
 * Authentication for hotel guests
 */

// Define access constant
define('USER_ACCESS', true);

// Load configuration
require_once '../config/constants.php';
require_once '../config/database.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Redirect if already logged in
if (isset($_SESSION['guest_id'])) {
    header('Location: ../account/dashboard.php');
    exit();
}

// Page configuration
$page_title = 'Guest Login';
$page_description = 'Sign in to your guest account to manage reservations';
$active_page = 'login';

$errors = [];
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    // Validate input
    if (empty($email)) {
        $errors[] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    
    if (empty($password)) {
        $errors[] = 'Password is required.';
    }
    
    // Check for too many login attempts
    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = 0;
        $_SESSION['last_attempt'] = time();
    }
    
    if ($_SESSION['login_attempts'] >= MAX_LOGIN_ATTEMPTS) {
        $time_diff = time() - $_SESSION['last_attempt'];
        if ($time_diff < LOCKOUT_TIME) {
            $remaining = LOCKOUT_TIME - $time_diff;
            $errors[] = "Too many failed attempts. Please try again in " . ceil($remaining / 60) . " minutes.";
        } else {
            $_SESSION['login_attempts'] = 0;
        }
    }
    
    // Attempt login if no errors
    if (empty($errors) && $_SESSION['login_attempts'] < MAX_LOGIN_ATTEMPTS) {
        try {
            $stmt = $conn->prepare("
                SELECT id, first_name, last_name, email, password, is_active, is_vip, phone, created_at
                FROM guests 
                WHERE email = ? AND is_active = 1
            ");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($user = $result->fetch_assoc()) {
                if (password_verify($password, $user['password'])) {
                    // Successful login
                    $_SESSION['guest_id'] = $user['id'];
                    $_SESSION['guest_name'] = $user['first_name'] . ' ' . $user['last_name'];
                    $_SESSION['guest_email'] = $user['email'];
                    $_SESSION['is_vip'] = $user['is_vip'];
                    $_SESSION['login_attempts'] = 0;
                    
                    // Update last login
                    $update_stmt = $conn->prepare("UPDATE guests SET last_login = NOW() WHERE id = ?");
                    $update_stmt->bind_param("i", $user['id']);
                    $update_stmt->execute();
                    
                    // Set remember me cookie if requested
                    if ($remember) {
                        $token = bin2hex(random_bytes(32));
                        $expires = time() + (30 * 24 * 60 * 60); // 30 days
                        
                        // Store token in database
                        $token_stmt = $conn->prepare("
                            INSERT INTO guest_tokens (guest_id, token, expires_at) 
                            VALUES (?, ?, FROM_UNIXTIME(?))
                            ON DUPLICATE KEY UPDATE token = VALUES(token), expires_at = VALUES(expires_at)
                        ");
                        $token_stmt->bind_param("isi", $user['id'], $token, $expires);
                        $token_stmt->execute();
                        
                        setcookie('remember_token', $token, $expires, '/', '', true, true);
                    }
                    
                    // Redirect to intended page or dashboard
                    $redirect = $_GET['redirect'] ?? '../account/dashboard.php';
                    header('Location: ' . $redirect);
                    exit();
                } else {
                    $_SESSION['login_attempts']++;
                    $_SESSION['last_attempt'] = time();
                    $errors[] = 'Invalid email address or password.';
                }
            } else {
                $_SESSION['login_attempts']++;
                $_SESSION['last_attempt'] = time();
                $errors[] = 'Invalid email address or password.';
            }
        } catch (Exception $e) {
            error_log("Login error: " . $e->getMessage());
            $errors[] = 'An error occurred. Please try again.';
        }
    }
}

// Include header
include '../includes/header.php';
?>

<div class="auth-container">
    <div class="container">
        <div class="auth-wrapper">
            <!-- Left side - Welcome message -->
            <div class="auth-welcome">
                <div class="welcome-content">
                    <h1>Welcome Back!</h1>
                    <p>Sign in to access your reservations, manage your profile, and enjoy exclusive member benefits.</p>
                    
                    <div class="welcome-features">
                        <div class="feature-item">
                            <i class="fas fa-calendar-check"></i>
                            <span>Manage your reservations</span>
                        </div>
                        <div class="feature-item">
                            <i class="fas fa-star"></i>
                            <span>Earn loyalty points</span>
                        </div>
                        <div class="feature-item">
                            <i class="fas fa-bell"></i>
                            <span>Get exclusive offers</span>
                        </div>
                        <div class="feature-item">
                            <i class="fas fa-headset"></i>
                            <span>Priority customer support</span>
                        </div>
                    </div>
                    
                    <div class="auth-switch">
                        <p>Don't have an account?</p>
                        <a href="register.php" class="btn btn-outline-primary">
                            <i class="fas fa-user-plus"></i> Create Account
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Right side - Login form -->
            <div class="auth-form-section">
                <div class="auth-form-container">
                    <div class="auth-header">
                        <h2>Sign In</h2>
                        <p>Enter your credentials to access your account</p>
                    </div>
                    
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle"></i>
                            <div>
                                <?php foreach ($errors as $error): ?>
                                    <div><?php echo htmlspecialchars($error); ?></div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($success)): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            <div><?php echo htmlspecialchars($success); ?></div>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" class="auth-form" novalidate>
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" class="form-control" 
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                                   placeholder="Enter your email address" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="password">Password</label>
                            <div class="password-input">
                                <input type="password" id="password" name="password" class="form-control" 
                                       placeholder="Enter your password" required>
                                <button type="button" class="password-toggle" onclick="togglePassword('password')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-check">
                                <input type="checkbox" id="remember" name="remember" class="form-check-input">
                                <label for="remember" class="form-check-label">Remember me</label>
                            </div>
                            <a href="forgot-password.php" class="forgot-link">Forgot password?</a>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-block">
                            <i class="fas fa-sign-in-alt"></i> Sign In
                        </button>
                    </form>
                    
                    <div class="auth-divider">
                        <span>or</span>
                    </div>
                    
                    <div class="guest-booking">
                        <p>Just need to make a reservation?</p>
                        <a href="../rooms/" class="btn btn-outline-secondary btn-block">
                            <i class="fas fa-search"></i> Browse Rooms as Guest
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Authentication Page Styles */
.auth-container {
    min-height: calc(100vh - var(--navbar-height));
    display: flex;
    align-items: center;
    padding: var(--space-8) 0;
    background: linear-gradient(135deg, var(--gray-50) 0%, var(--blue-50) 100%);
}

.auth-wrapper {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: var(--space-8);
    max-width: 1000px;
    margin: 0 auto;
    background: var(--white);
    border-radius: var(--border-radius-xl);
    box-shadow: var(--shadow-xl);
    overflow: hidden;
}

.auth-welcome {
    background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
    color: var(--white);
    padding: var(--space-12);
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.welcome-content h1 {
    font-size: var(--font-size-4xl);
    margin-bottom: var(--space-4);
    color: var(--white);
}

.welcome-content p {
    font-size: var(--font-size-lg);
    margin-bottom: var(--space-8);
    opacity: 0.9;
    line-height: var(--line-height-relaxed);
}

.welcome-features {
    margin-bottom: var(--space-8);
}

.feature-item {
    display: flex;
    align-items: center;
    gap: var(--space-3);
    margin-bottom: var(--space-4);
    font-size: var(--font-size-base);
}

.feature-item i {
    width: 20px;
    opacity: 0.8;
}

.auth-switch {
    text-align: center;
}

.auth-switch p {
    margin-bottom: var(--space-3);
    opacity: 0.9;
}

.auth-form-section {
    padding: var(--space-12);
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.auth-header {
    text-align: center;
    margin-bottom: var(--space-8);
}

.auth-header h2 {
    font-size: var(--font-size-3xl);
    margin-bottom: var(--space-2);
    color: var(--gray-900);
}

.auth-header p {
    color: var(--gray-600);
    margin-bottom: 0;
}

.auth-form .form-group {
    margin-bottom: var(--space-6);
}

.password-input {
    position: relative;
}

.password-toggle {
    position: absolute;
    right: var(--space-3);
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: var(--gray-500);
    cursor: pointer;
    padding: var(--space-2);
    transition: var(--transition-colors);
}

.password-toggle:hover {
    color: var(--primary);
}

.form-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: var(--space-6);
}

.form-check {
    display: flex;
    align-items: center;
    gap: var(--space-2);
}

.form-check-input {
    width: auto;
    margin: 0;
}

.forgot-link {
    color: var(--primary);
    font-size: var(--font-size-sm);
    text-decoration: none;
}

.forgot-link:hover {
    text-decoration: underline;
}

.btn-block {
    width: 100%;
    margin-bottom: var(--space-4);
}

.auth-divider {
    text-align: center;
    position: relative;
    margin: var(--space-6) 0;
}

.auth-divider::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 0;
    right: 0;
    height: 1px;
    background: var(--gray-200);
}

.auth-divider span {
    background: var(--white);
    padding: 0 var(--space-4);
    color: var(--gray-500);
    font-size: var(--font-size-sm);
}

.guest-booking {
    text-align: center;
}

.guest-booking p {
    margin-bottom: var(--space-3);
    color: var(--gray-600);
    font-size: var(--font-size-sm);
}

.alert {
    display: flex;
    align-items: flex-start;
    gap: var(--space-3);
    padding: var(--space-4);
    border-radius: var(--border-radius);
    margin-bottom: var(--space-6);
}

.alert-danger {
    background: #fef2f2;
    color: #dc2626;
    border: 1px solid #fecaca;
}

.alert-success {
    background: #f0fdf4;
    color: #166534;
    border: 1px solid #bbf7d0;
}

/* Responsive Design */
@media (max-width: 768px) {
    .auth-wrapper {
        grid-template-columns: 1fr;
    }
    
    .auth-welcome {
        padding: var(--space-8);
    }
    
    .auth-form-section {
        padding: var(--space-8);
    }
    
    .form-row {
        flex-direction: column;
        align-items: stretch;
        gap: var(--space-3);
    }
    
    .welcome-content h1 {
        font-size: var(--font-size-3xl);
    }
}

@media (max-width: 480px) {
    .auth-container {
        padding: var(--space-4) 0;
    }
    
    .auth-welcome,
    .auth-form-section {
        padding: var(--space-6);
    }
}
</style>

<script>
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    const button = input.nextElementSibling;
    const icon = button.querySelector('i');
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// Form validation
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('.auth-form');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    
    form.addEventListener('submit', function(e) {
        let isValid = true;
        
        // Clear previous errors
        document.querySelectorAll('.form-error').forEach(error => error.remove());
        
        // Validate email
        if (!emailInput.value.trim()) {
            showFieldError(emailInput, 'Email address is required');
            isValid = false;
        } else if (!isValidEmail(emailInput.value)) {
            showFieldError(emailInput, 'Please enter a valid email address');
            isValid = false;
        }
        
        // Validate password
        if (!passwordInput.value) {
            showFieldError(passwordInput, 'Password is required');
            isValid = false;
        }
        
        if (!isValid) {
            e.preventDefault();
        }
    });
    
    function showFieldError(input, message) {
        const error = document.createElement('div');
        error.className = 'form-error';
        error.style.color = 'var(--danger)';
        error.style.fontSize = 'var(--font-size-sm)';
        error.style.marginTop = 'var(--space-1)';
        error.textContent = message;
        
        input.parentNode.appendChild(error);
        input.style.borderColor = 'var(--danger)';
        
        // Clear error on input
        input.addEventListener('input', function() {
            error.remove();
            input.style.borderColor = '';
        }, { once: true });
    }
    
    function isValidEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }
});
</script>

<?php include '../includes/footer.php'; ?>