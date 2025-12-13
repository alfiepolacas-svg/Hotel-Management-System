<?php
/**
 * Change Password
 * 
 * Allow guests to change their password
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

// Check if user is logged in
if (!isset($_SESSION['guest_id'])) {
    header('Location: ../auth/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit();
}

$guest_id = $_SESSION['guest_id'];
$errors = [];
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validate input
    if (empty($current_password)) {
        $errors[] = 'Current password is required.';
    }
    
    if (empty($new_password)) {
        $errors[] = 'New password is required.';
    } elseif (strlen($new_password) < 8) {
        $errors[] = 'New password must be at least 8 characters.';
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/', $new_password)) {
        $errors[] = 'New password must contain at least one lowercase letter, one uppercase letter, and one number.';
    }
    
    if ($new_password !== $confirm_password) {
        $errors[] = 'Password confirmation does not match.';
    }
    
    // Check current password
    if (empty($errors)) {
        try {
            $password_stmt = $conn->prepare("SELECT password FROM guests WHERE id = ?");
            $password_stmt->bind_param("i", $guest_id);
            $password_stmt->execute();
            $result = $password_stmt->get_result()->fetch_assoc();
            
            if (!$result || !password_verify($current_password, $result['password'])) {
                $errors[] = 'Current password is incorrect.';
            }
        } catch (Exception $e) {
            error_log("Password verification error: " . $e->getMessage());
            $errors[] = 'An error occurred while verifying your current password.';
        }
    }
    
    // Update password if no errors
    if (empty($errors)) {
        try {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            $update_stmt = $conn->prepare("UPDATE guests SET password = ? WHERE id = ?");
            $update_stmt->bind_param("si", $hashed_password, $guest_id);
            
            if ($update_stmt->execute()) {
                $success = 'Password changed successfully!';
                
                // Clear form fields after successful update
                $_POST = [];
            } else {
                $errors[] = 'Failed to update password. Please try again.';
            }
        } catch (Exception $e) {
            error_log("Password update error: " . $e->getMessage());
            $errors[] = 'An error occurred while updating your password.';
        }
    }
}

// Page configuration
$page_title = 'Change Password';
$page_description = 'Update your account password';
$active_page = 'change-password';

// Include header
include '../includes/header.php';
?>

<!-- Page Header -->
<section class="page-header">
    <div class="container">
        <div class="header-content">
            <h1>Change Password</h1>
            <p>Update your account password to keep your account secure</p>
        </div>
    </div>
</section>

<!-- Password Change Content -->
<section class="password-container">
    <div class="container">
        <div class="password-grid">
            <!-- Left Sidebar - Navigation -->
            <div class="profile-sidebar">
                <div class="profile-nav">
                    <a href="dashboard.php" class="nav-item">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="profile.php" class="nav-item">
                        <i class="fas fa-user"></i>
                        <span>Profile Information</span>
                    </a>
                    <a href="change-password.php" class="nav-item active">
                        <i class="fas fa-key"></i>
                        <span>Change Password</span>
                    </a>
                    <a href="bookings.php" class="nav-item">
                        <i class="fas fa-calendar-alt"></i>
                        <span>My Bookings</span>
                    </a>
                    <a href="../auth/logout.php" class="nav-item logout">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </div>
                
                <!-- Security Tips -->
                <div class="security-tips">
                    <h4>Password Security Tips</h4>
                    <ul>
                        <li><i class="fas fa-check"></i> Use at least 8 characters</li>
                        <li><i class="fas fa-check"></i> Include uppercase and lowercase letters</li>
                        <li><i class="fas fa-check"></i> Add numbers and symbols</li>
                        <li><i class="fas fa-check"></i> Avoid common words or patterns</li>
                        <li><i class="fas fa-check"></i> Don't reuse old passwords</li>
                    </ul>
                </div>
            </div>
            
            <!-- Main Content - Password Form -->
            <div class="password-main">
                <div class="password-section">
                    <div class="section-header">
                        <h2>Update Password</h2>
                        <p>Enter your current password and choose a new secure password</p>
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
                    
                    <form method="POST" class="password-form" novalidate>
                        <div class="form-group">
                            <label for="current_password">Current Password *</label>
                            <div class="password-input">
                                <input type="password" id="current_password" name="current_password" class="form-control" 
                                       placeholder="Enter your current password" required>
                                <button type="button" class="password-toggle" onclick="togglePassword('current_password')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="new_password">New Password *</label>
                            <div class="password-input">
                                <input type="password" id="new_password" name="new_password" class="form-control" 
                                       placeholder="Enter your new password" required>
                                <button type="button" class="password-toggle" onclick="togglePassword('new_password')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="password-strength" id="passwordStrength"></div>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password *</label>
                            <div class="password-input">
                                <input type="password" id="confirm_password" name="confirm_password" class="form-control" 
                                       placeholder="Confirm your new password" required>
                                <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="password-requirements">
                            <p>New password must contain:</p>
                            <ul>
                                <li id="length">At least 8 characters</li>
                                <li id="lowercase">One lowercase letter (a-z)</li>
                                <li id="uppercase">One uppercase letter (A-Z)</li>
                                <li id="number">One number (0-9)</li>
                            </ul>
                        </div>
                        
                        <div class="form-actions">
                            <a href="dashboard.php" class="btn btn-outline-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                            <button type="submit" class="btn btn-primary" id="changePasswordBtn">
                                <i class="fas fa-save"></i> Change Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
/* Page Header */
.page-header {
    background: linear-gradient(135deg, var(--gray-100) 0%, var(--gray-200) 100%);
    padding: var(--space-8) 0;
    border-bottom: 1px solid var(--gray-300);
}

.header-content h1 {
    color: var(--gray-900);
    margin-bottom: var(--space-2);
    font-size: var(--font-size-3xl);
}

.header-content p {
    color: var(--gray-600);
    margin: 0;
}

/* Password Container */
.password-container {
    padding: var(--space-12) 0;
}

.password-grid {
    display: grid;
    grid-template-columns: 280px 1fr;
    gap: var(--space-12);
}

/* Profile Sidebar (reused styles) */
.profile-sidebar {
    display: flex;
    flex-direction: column;
    gap: var(--space-6);
}

.profile-nav {
    background: var(--white);
    border: 1px solid var(--gray-200);
    border-radius: var(--border-radius-lg);
    padding: var(--space-2);
}

.nav-item {
    display: flex;
    align-items: center;
    gap: var(--space-3);
    padding: var(--space-4);
    color: var(--gray-700);
    text-decoration: none;
    border-radius: var(--border-radius);
    transition: var(--transition);
    margin-bottom: var(--space-1);
}

.nav-item:hover,
.nav-item.active {
    background: var(--blue-50);
    color: var(--primary);
}

.nav-item.logout:hover {
    background: var(--red-50);
    color: var(--danger);
}

.nav-item i {
    width: 20px;
    text-align: center;
}

/* Security Tips */
.security-tips {
    background: var(--white);
    border: 1px solid var(--gray-200);
    border-radius: var(--border-radius-lg);
    padding: var(--space-6);
}

.security-tips h4 {
    color: var(--gray-900);
    margin-bottom: var(--space-4);
    font-size: var(--font-size-base);
    display: flex;
    align-items: center;
    gap: var(--space-2);
}

.security-tips h4::before {
    content: '';
    width: 20px;
    height: 20px;
    background: var(--success);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: 'Font Awesome 5 Free';
    font-weight: 900;
    font-size: var(--font-size-xs);
    color: var(--white);
}

.security-tips ul {
    list-style: none;
    padding: 0;
    margin: 0;
}

.security-tips li {
    display: flex;
    align-items: center;
    gap: var(--space-2);
    margin-bottom: var(--space-2);
    color: var(--gray-600);
    font-size: var(--font-size-sm);
}

.security-tips li i {
    color: var(--success);
    font-size: var(--font-size-xs);
    width: 12px;
}

/* Password Main */
.password-main {
    background: var(--white);
    border: 1px solid var(--gray-200);
    border-radius: var(--border-radius-lg);
    padding: var(--space-8);
}

.section-header {
    margin-bottom: var(--space-8);
    padding-bottom: var(--space-6);
    border-bottom: 1px solid var(--gray-200);
}

.section-header h2 {
    color: var(--gray-900);
    margin-bottom: var(--space-2);
}

.section-header p {
    color: var(--gray-600);
    margin: 0;
}

/* Password Form */
.password-form .form-group {
    margin-bottom: var(--space-6);
}

.password-form label {
    font-weight: var(--font-weight-medium);
    color: var(--gray-700);
    margin-bottom: var(--space-2);
    display: block;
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

/* Password Requirements */
.password-requirements {
    background: var(--gray-50);
    border: 1px solid var(--gray-200);
    border-radius: var(--border-radius);
    padding: var(--space-6);
    margin-bottom: var(--space-8);
}

.password-requirements p {
    margin-bottom: var(--space-3);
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
    font-size: var(--font-size-sm);
}

.password-requirements li::before {
    content: '✗';
    color: var(--danger);
    font-weight: bold;
    width: 16px;
}

.password-requirements li.valid::before {
    content: '✓';
    color: var(--success);
}

/* Form Actions */
.form-actions {
    display: flex;
    justify-content: flex-end;
    gap: var(--space-4);
    margin-top: var(--space-8);
    padding-top: var(--space-8);
    border-top: 2px solid var(--gray-200);
}

/* Alert Styles */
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
@media (max-width: 1024px) {
    .password-grid {
        grid-template-columns: 1fr;
        gap: var(--space-8);
    }
    
    .profile-sidebar {
        order: 2;
    }
    
    .profile-nav {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: var(--space-2);
    }
    
    .nav-item {
        justify-content: center;
        text-align: center;
        margin-bottom: 0;
    }
}

@media (max-width: 768px) {
    .form-actions {
        flex-direction: column;
        align-items: stretch;
    }
    
    .form-actions .btn {
        width: 100%;
        margin-bottom: var(--space-3);
    }
    
    .form-actions .btn:last-child {
        margin-bottom: 0;
    }
    
    .profile-nav {
        grid-template-columns: 1fr;
    }
    
    .nav-item {
        justify-content: flex-start;
    }
}

@media (max-width: 480px) {
    .password-container {
        padding: var(--space-8) 0;
    }
    
    .password-main {
        padding: var(--space-6) var(--space-4);
    }
    
    .security-tips {
        padding: var(--space-4);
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
    const newPasswordInput = document.getElementById('new_password');
    const confirmPasswordInput = document.getElementById('confirm_password');
    const strengthIndicator = document.getElementById('passwordStrength');
    const requirements = {
        length: document.getElementById('length'),
        lowercase: document.getElementById('lowercase'),
        uppercase: document.getElementById('uppercase'),
        number: document.getElementById('number')
    };
    
    newPasswordInput.addEventListener('input', function() {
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
    const form = document.querySelector('.password-form');
    const changePasswordBtn = document.getElementById('changePasswordBtn');
    
    form.addEventListener('submit', function(e) {
        let isValid = true;
        
        // Clear previous errors
        document.querySelectorAll('.form-error').forEach(error => error.remove());
        
        // Get form values
        const currentPassword = document.getElementById('current_password').value;
        const newPassword = newPasswordInput.value;
        const confirmPassword = confirmPasswordInput.value;
        
        // Validate current password
        if (!currentPassword) {
            showFieldError(document.getElementById('current_password'), 'Current password is required');
            isValid = false;
        }
        
        // Validate new password
        if (!newPassword) {
            showFieldError(newPasswordInput, 'New password is required');
            isValid = false;
        } else if (newPassword.length < 8) {
            showFieldError(newPasswordInput, 'New password must be at least 8 characters');
            isValid = false;
        } else if (!/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/.test(newPassword)) {
            showFieldError(newPasswordInput, 'Password must contain uppercase, lowercase, and number');
            isValid = false;
        }
        
        // Validate password confirmation
        if (newPassword !== confirmPassword) {
            showFieldError(confirmPasswordInput, 'Password confirmation does not match');
            isValid = false;
        }
        
        // Check if new password is same as current
        if (currentPassword && newPassword && currentPassword === newPassword) {
            showFieldError(newPasswordInput, 'New password must be different from current password');
            isValid = false;
        }
        
        if (!isValid) {
            e.preventDefault();
        } else {
            // Show loading state
            changePasswordBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Changing Password...';
            changePasswordBtn.disabled = true;
        }
    });
    
    function showFieldError(input, message) {
        const error = document.createElement('div');
        error.className = 'form-error';
        error.style.color = 'var(--danger)';
        error.style.fontSize = 'var(--font-size-sm)';
        error.style.marginTop = 'var(--space-1)';
        error.textContent = message;
        
        input.closest('.form-group').appendChild(error);
        input.style.borderColor = 'var(--danger)';
        
        // Clear error on input
        input.addEventListener('input', function() {
            if (error.parentNode) {
                error.remove();
            }
            input.style.borderColor = '';
        }, { once: true });
    }
});
</script>

<?php include '../includes/footer.php'; ?>