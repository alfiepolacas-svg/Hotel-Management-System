<?php
/**
 * Guest Registration Page
 * 
 * Account creation for hotel guests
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
$page_title = 'Create Guest Account';
$page_description = 'Join our hotel family and enjoy exclusive benefits';
$active_page = 'register';

$errors = [];
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $terms = isset($_POST['terms']);
    $newsletter = isset($_POST['newsletter']);
    
    // Validate input
    if (empty($first_name)) {
        $errors[] = 'First name is required.';
    } elseif (strlen($first_name) < 2) {
        $errors[] = 'First name must be at least 2 characters.';
    }
    
    if (empty($last_name)) {
        $errors[] = 'Last name is required.';
    } elseif (strlen($last_name) < 2) {
        $errors[] = 'Last name must be at least 2 characters.';
    }
    
    if (empty($email)) {
        $errors[] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    
    if (empty($phone)) {
        $errors[] = 'Phone number is required.';
    } elseif (!preg_match('/^[\+]?[\d\s\-\(\)]{10,}$/', $phone)) {
        $errors[] = 'Please enter a valid phone number.';
    }
    
    if (empty($password)) {
        $errors[] = 'Password is required.';
    } elseif (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/', $password)) {
        $errors[] = 'Password must contain at least one lowercase letter, one uppercase letter, and one number.';
    }
    
    if ($password !== $confirm_password) {
        $errors[] = 'Password confirmation does not match.';
    }
    
    if (!$terms) {
        $errors[] = 'You must agree to the terms and conditions.';
    }
    
    // Check if email already exists
    if (empty($errors)) {
        try {
            $check_stmt = $conn->prepare("SELECT id FROM guests WHERE email = ?");
            $check_stmt->bind_param("s", $email);
            $check_stmt->execute();
            if ($check_stmt->get_result()->num_rows > 0) {
                $errors[] = 'An account with this email address already exists.';
            }
        } catch (Exception $e) {
            error_log("Registration check error: " . $e->getMessage());
            $errors[] = 'An error occurred. Please try again.';
        }
    }
    
    // Create account if no errors
    if (empty($errors)) {
        try {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $conn->prepare("
                INSERT INTO guests (first_name, last_name, email, phone, password, newsletter_subscribed, created_at)
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->bind_param("sssssi", $first_name, $last_name, $email, $phone, $hashed_password, $newsletter);
            
            if ($stmt->execute()) {
                $guest_id = $conn->insert_id;
                
                // Auto-login after registration
                $_SESSION['guest_id'] = $guest_id;
                $_SESSION['guest_name'] = $first_name . ' ' . $last_name;
                $_SESSION['guest_email'] = $email;
                $_SESSION['is_vip'] = 0;
                
                $success = 'Account created successfully! Welcome to ' . SITE_NAME . '!';
                
                // Redirect after 2 seconds
                echo "<script>
                    setTimeout(function() {
                        window.location.href = '../account/dashboard.php';
                    }, 2000);
                </script>";
            } else {
                $errors[] = 'Failed to create account. Please try again.';
            }
        } catch (Exception $e) {
            error_log("Registration error: " . $e->getMessage());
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
                    <h1>Join Our Hotel Family!</h1>
                    <p>Create your guest account and unlock exclusive benefits, manage reservations, and enjoy personalized service.</p>
                    
                    <div class="welcome-features">
                        <div class="feature-item">
                            <i class="fas fa-gift"></i>
                            <span>Exclusive member discounts</span>
                        </div>
                        <div class="feature-item">
                            <i class="fas fa-history"></i>
                            <span>Easy booking history</span>
                        </div>
                        <div class="feature-item">
                            <i class="fas fa-user-shield"></i>
                            <span>Secure account management</span>
                        </div>
                        <div class="feature-item">
                            <i class="fas fa-crown"></i>
                            <span>VIP upgrade opportunities</span>
                        </div>
                    </div>
                    
                    <div class="auth-switch">
                        <p>Already have an account?</p>
                        <a href="login.php" class="btn btn-outline-primary">
                            <i class="fas fa-sign-in-alt"></i> Sign In
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Right side - Registration form -->
            <div class="auth-form-section">
                <div class="auth-form-container">
                    <div class="auth-header">
                        <h2>Create Account</h2>
                        <p>Fill in your details to get started</p>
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
                        <div class="form-row-double">
                            <div class="form-group">
                                <label for="first_name">First Name</label>
                                <input type="text" id="first_name" name="first_name" class="form-control" 
                                       value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>"
                                       placeholder="Enter your first name" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="last_name">Last Name</label>
                                <input type="text" id="last_name" name="last_name" class="form-control" 
                                       value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>"
                                       placeholder="Enter your last name" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" class="form-control" 
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                                   placeholder="Enter your email address" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone" class="form-control" 
                                   value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>"
                                   placeholder="Enter your phone number" required>
                        </div>
                        
                        <div class="form-row-double">
                            <div class="form-group">
                                <label for="password">Password</label>
                                <div class="password-input">
                                    <input type="password" id="password" name="password" class="form-control" 
                                           placeholder="Create a strong password" required>
                                    <button type="button" class="password-toggle" onclick="togglePassword('password')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div class="password-strength" id="passwordStrength"></div>
                            </div>
                            
                            <div class="form-group">
                                <label for="confirm_password">Confirm Password</label>
                                <div class="password-input">
                                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" 
                                           placeholder="Confirm your password" required>
                                    <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="password-requirements">
                            <p>Password must contain:</p>
                            <ul>
                                <li id="length">At least 8 characters</li>
                                <li id="lowercase">One lowercase letter (a-z)</li>
                                <li id="uppercase">One uppercase letter (A-Z)</li>
                                <li id="number">One number (0-9)</li>
                            </ul>
                        </div>
                        
                        <div class="form-check-group">
                            <div class="form-check">
                                <input type="checkbox" id="terms" name="terms" class="form-check-input" required>
                                <label for="terms" class="form-check-label">
                                    I agree to the <a href="../pages/terms.php" target="_blank">Terms & Conditions</a> 
                                    and <a href="../pages/privacy.php" target="_blank">Privacy Policy</a>
                                </label>
                            </div>
                            
                            <div class="form-check">
                                <input type="checkbox" id="newsletter" name="newsletter" class="form-check-input">
                                <label for="newsletter" class="form-check-label">
                                    Subscribe to newsletter for exclusive offers and updates
                                </label>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-block" id="submitBtn">
                            <i class="fas fa-user-plus"></i> Create Account
                        </button>
                    </form>
                    
                    <div class="auth-divider">
                        <span>or</span>
                    </div>
                    
                    <div class="guest-booking">
                        <p>Just browsing for now?</p>
                        <a href="../rooms/" class="btn btn-outline-secondary btn-block">
                            <i class="fas fa-search"></i> Explore Rooms as Guest
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Additional styles for registration form */
.form-row-double {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: var(--space-4);
    margin-bottom: var(--space-6);
}

.password-requirements {
    margin-bottom: var(--space-6);
    padding: var(--space-4);
    background: var(--gray-50);
    border-radius: var(--border-radius);
    font-size: var(--font-size-sm);
}

.password-requirements p {
    margin-bottom: var(--space-2);
    font-weight: var(--font-weight-medium);
    color: var(--gray-700);
}

.password-requirements ul {
    list-style: none;
    margin: 0;
    padding: 0;
}

.password-requirements li {
    display: flex;
    align-items: center;
    gap: var(--space-2);
    margin-bottom: var(--space-1);
    color: var(--gray-600);
}

.password-requirements li::before {
    content: '✗';
    color: var(--danger);
    font-weight: bold;
}

.password-requirements li.valid::before {
    content: '✓';
    color: var(--success);
}

.password-strength {
    margin-top: var(--space-2);
    height: 4px;
    border-radius: 2px;
    background: var(--gray-200);
    position: relative;
    overflow: hidden;
}

.password-strength::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    height: 100%;
    width: 0%;
    transition: var(--transition);
    border-radius: 2px;
}

.password-strength.weak::after {
    width: 33%;
    background: var(--danger);
}

.password-strength.medium::after {
    width: 66%;
    background: var(--warning);
}

.password-strength.strong::after {
    width: 100%;
    background: var(--success);
}

.form-check-group {
    margin-bottom: var(--space-6);
}

.form-check-group .form-check {
    margin-bottom: var(--space-3);
}

.form-check {
    display: flex;
    align-items: flex-start;
    gap: var(--space-2);
}

.form-check-input {
    width: auto;
    margin: 0;
    margin-top: 2px;
}

.form-check-label {
    margin-bottom: 0;
    font-size: var(--font-size-sm);
    line-height: var(--line-height-normal);
}

.form-check-label a {
    color: var(--primary);
    text-decoration: none;
}

.form-check-label a:hover {
    text-decoration: underline;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .form-row-double {
        grid-template-columns: 1fr;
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

// Password strength checker
document.addEventListener('DOMContentLoaded', function() {
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirm_password');
    const strengthIndicator = document.getElementById('passwordStrength');
    const requirements = {
        length: document.getElementById('length'),
        lowercase: document.getElementById('lowercase'),
        uppercase: document.getElementById('uppercase'),
        number: document.getElementById('number')
    };
    
    passwordInput.addEventListener('input', function() {
        const password = this.value;
        let strength = 0;
        
        // Check length
        if (password.length >= 8) {
            requirements.length.classList.add('valid');
            strength++;
        } else {
            requirements.length.classList.remove('valid');
        }
        
        // Check lowercase
        if (/[a-z]/.test(password)) {
            requirements.lowercase.classList.add('valid');
            strength++;
        } else {
            requirements.lowercase.classList.remove('valid');
        }
        
        // Check uppercase
        if (/[A-Z]/.test(password)) {
            requirements.uppercase.classList.add('valid');
            strength++;
        } else {
            requirements.uppercase.classList.remove('valid');
        }
        
        // Check number
        if (/\d/.test(password)) {
            requirements.number.classList.add('valid');
            strength++;
        } else {
            requirements.number.classList.remove('valid');
        }
        
        // Update strength indicator
        strengthIndicator.className = 'password-strength';
        if (strength === 1 || strength === 2) {
            strengthIndicator.classList.add('weak');
        } else if (strength === 3) {
            strengthIndicator.classList.add('medium');
        } else if (strength === 4) {
            strengthIndicator.classList.add('strong');
        }
    });
    
    // Form validation
    const form = document.querySelector('.auth-form');
    
    form.addEventListener('submit', function(e) {
        let isValid = true;
        
        // Clear previous errors
        document.querySelectorAll('.form-error').forEach(error => error.remove());
        
        // Validate all fields
        const fields = [
            { input: document.getElementById('first_name'), message: 'First name is required', minLength: 2 },
            { input: document.getElementById('last_name'), message: 'Last name is required', minLength: 2 },
            { input: document.getElementById('email'), message: 'Valid email is required', type: 'email' },
            { input: document.getElementById('phone'), message: 'Valid phone number is required', type: 'phone' }
        ];
        
        fields.forEach(field => {
            const value = field.input.value.trim();
            
            if (!value) {
                showFieldError(field.input, field.message);
                isValid = false;
            } else if (field.minLength && value.length < field.minLength) {
                showFieldError(field.input, `Minimum ${field.minLength} characters required`);
                isValid = false;
            } else if (field.type === 'email' && !isValidEmail(value)) {
                showFieldError(field.input, 'Please enter a valid email address');
                isValid = false;
            } else if (field.type === 'phone' && !isValidPhone(value)) {
                showFieldError(field.input, 'Please enter a valid phone number');
                isValid = false;
            }
        });
        
        // Validate password
        const password = passwordInput.value;
        if (!password) {
            showFieldError(passwordInput, 'Password is required');
            isValid = false;
        } else if (password.length < 8) {
            showFieldError(passwordInput, 'Password must be at least 8 characters');
            isValid = false;
        } else if (!/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/.test(password)) {
            showFieldError(passwordInput, 'Password must contain uppercase, lowercase, and number');
            isValid = false;
        }
        
        // Validate password confirmation
        if (password !== confirmPasswordInput.value) {
            showFieldError(confirmPasswordInput, 'Password confirmation does not match');
            isValid = false;
        }
        
        // Validate terms
        if (!document.getElementById('terms').checked) {
            showFieldError(document.getElementById('terms'), 'You must agree to the terms and conditions');
            isValid = false;
        }
        
        if (!isValid) {
            e.preventDefault();
        } else {
            // Show loading state
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating Account...';
            submitBtn.disabled = true;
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
    
    function isValidPhone(phone) {
        const re = /^[\+]?[\d\s\-\(\)]{10,}$/;
        return re.test(phone);
    }
});
</script>

<?php include '../includes/footer.php'; ?>