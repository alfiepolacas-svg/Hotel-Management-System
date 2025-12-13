<?php
/**
 * Guest Profile Management
 * 
 * Edit guest account information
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
$guest_data = [];
$errors = [];
$success = '';

// Get current guest data
try {
    $guest_stmt = $conn->prepare("
        SELECT first_name, last_name, email, phone, address, city, country, 
               newsletter_subscribed, created_at, last_login
        FROM guests WHERE id = ?
    ");
    $guest_stmt->bind_param("i", $guest_id);
    $guest_stmt->execute();
    $guest_data = $guest_stmt->get_result()->fetch_assoc();
    
    if (!$guest_data) {
        // Guest not found, logout
        session_destroy();
        header('Location: ../auth/login.php');
        exit();
    }
} catch (Exception $e) {
    error_log("Profile fetch error: " . $e->getMessage());
    $errors[] = 'Error loading profile data.';
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $country = trim($_POST['country'] ?? '');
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
    
    // Check if email is already used by another guest
    if (empty($errors) && $email !== $guest_data['email']) {
        try {
            $email_check_stmt = $conn->prepare("SELECT id FROM guests WHERE email = ? AND id != ?");
            $email_check_stmt->bind_param("si", $email, $guest_id);
            $email_check_stmt->execute();
            if ($email_check_stmt->get_result()->num_rows > 0) {
                $errors[] = 'This email address is already in use by another account.';
            }
        } catch (Exception $e) {
            error_log("Email check error: " . $e->getMessage());
            $errors[] = 'An error occurred while validating email.';
        }
    }
    
    // Update profile if no errors
    if (empty($errors)) {
        try {
            $update_stmt = $conn->prepare("
                UPDATE guests SET 
                    first_name = ?, last_name = ?, email = ?, phone = ?,
                    address = ?, city = ?, country = ?, newsletter_subscribed = ?
                WHERE id = ?
            ");
            $update_stmt->bind_param("sssssssii", 
                $first_name, $last_name, $email, $phone,
                $address, $city, $country, $newsletter, $guest_id
            );
            
            if ($update_stmt->execute()) {
                // Update session data
                $_SESSION['guest_name'] = $first_name . ' ' . $last_name;
                $_SESSION['guest_email'] = $email;
                
                // Refresh guest data
                $guest_data = [
                    'first_name' => $first_name,
                    'last_name' => $last_name,
                    'email' => $email,
                    'phone' => $phone,
                    'address' => $address,
                    'city' => $city,
                    'country' => $country,
                    'newsletter_subscribed' => $newsletter,
                    'created_at' => $guest_data['created_at'],
                    'last_login' => $guest_data['last_login']
                ];
                
                $success = 'Profile updated successfully!';
            } else {
                $errors[] = 'Failed to update profile. Please try again.';
            }
        } catch (Exception $e) {
            error_log("Profile update error: " . $e->getMessage());
            $errors[] = 'An error occurred while updating profile.';
        }
    }
}

// Page configuration
$page_title = 'Edit Profile';
$page_description = 'Manage your account information and preferences';
$active_page = 'profile';

// Include header
include '../includes/header.php';
?>

<!-- Page Header -->
<section class="page-header">
    <div class="container">
        <div class="header-content">
            <h1>Edit Profile</h1>
            <p>Update your personal information and account preferences</p>
        </div>
    </div>
</section>

<!-- Profile Content -->
<section class="profile-container">
    <div class="container">
        <div class="profile-grid">
            <!-- Left Sidebar - Navigation -->
            <div class="profile-sidebar">
                <div class="profile-nav">
                    <a href="dashboard.php" class="nav-item">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="profile.php" class="nav-item active">
                        <i class="fas fa-user"></i>
                        <span>Profile Information</span>
                    </a>
                    <a href="change-password.php" class="nav-item">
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
                
                <div class="account-info">
                    <div class="account-stats">
                        <h4>Account Information</h4>
                        <div class="stat-item">
                            <span class="label">Member Since:</span>
                            <span class="value"><?php echo date('F Y', strtotime($guest_data['created_at'])); ?></span>
                        </div>
                        <?php if ($guest_data['last_login']): ?>
                            <div class="stat-item">
                                <span class="label">Last Login:</span>
                                <span class="value"><?php echo date('M j, Y', strtotime($guest_data['last_login'])); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Main Content - Profile Form -->
            <div class="profile-main">
                <div class="profile-section">
                    <div class="section-header">
                        <h2>Personal Information</h2>
                        <p>Update your personal details and contact information</p>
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
                    
                    <form method="POST" class="profile-form" novalidate>
                        <div class="form-section">
                            <h3>Basic Information</h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="first_name">First Name *</label>
                                    <input type="text" id="first_name" name="first_name" class="form-control" 
                                           value="<?php echo htmlspecialchars($guest_data['first_name']); ?>"
                                           placeholder="Enter your first name" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="last_name">Last Name *</label>
                                    <input type="text" id="last_name" name="last_name" class="form-control" 
                                           value="<?php echo htmlspecialchars($guest_data['last_name']); ?>"
                                           placeholder="Enter your last name" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h3>Contact Information</h3>
                            
                            <div class="form-group">
                                <label for="email">Email Address *</label>
                                <input type="email" id="email" name="email" class="form-control" 
                                       value="<?php echo htmlspecialchars($guest_data['email']); ?>"
                                       placeholder="Enter your email address" required>
                                <small class="form-text">This email will be used for booking confirmations</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="phone">Phone Number *</label>
                                <input type="tel" id="phone" name="phone" class="form-control" 
                                       value="<?php echo htmlspecialchars($guest_data['phone']); ?>"
                                       placeholder="Enter your phone number" required>
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h3>Address Information</h3>
                            
                            <div class="form-group">
                                <label for="address">Street Address</label>
                                <input type="text" id="address" name="address" class="form-control" 
                                       value="<?php echo htmlspecialchars($guest_data['address'] ?? ''); ?>"
                                       placeholder="Enter your street address">
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="city">City</label>
                                    <input type="text" id="city" name="city" class="form-control" 
                                           value="<?php echo htmlspecialchars($guest_data['city'] ?? ''); ?>"
                                           placeholder="Enter your city">
                                </div>
                                
                                <div class="form-group">
                                    <label for="country">Country</label>
                                    <select id="country" name="country" class="form-control">
                                        <option value="">Select your country</option>
                                        <option value="Philippines" <?php echo ($guest_data['country'] ?? '') === 'Philippines' ? 'selected' : ''; ?>>Philippines</option>
                                        <option value="United States" <?php echo ($guest_data['country'] ?? '') === 'United States' ? 'selected' : ''; ?>>United States</option>
                                        <option value="Canada" <?php echo ($guest_data['country'] ?? '') === 'Canada' ? 'selected' : ''; ?>>Canada</option>
                                        <option value="United Kingdom" <?php echo ($guest_data['country'] ?? '') === 'United Kingdom' ? 'selected' : ''; ?>>United Kingdom</option>
                                        <option value="Australia" <?php echo ($guest_data['country'] ?? '') === 'Australia' ? 'selected' : ''; ?>>Australia</option>
                                        <option value="Japan" <?php echo ($guest_data['country'] ?? '') === 'Japan' ? 'selected' : ''; ?>>Japan</option>
                                        <option value="South Korea" <?php echo ($guest_data['country'] ?? '') === 'South Korea' ? 'selected' : ''; ?>>South Korea</option>
                                        <option value="Singapore" <?php echo ($guest_data['country'] ?? '') === 'Singapore' ? 'selected' : ''; ?>>Singapore</option>
                                        <option value="Malaysia" <?php echo ($guest_data['country'] ?? '') === 'Malaysia' ? 'selected' : ''; ?>>Malaysia</option>
                                        <option value="Thailand" <?php echo ($guest_data['country'] ?? '') === 'Thailand' ? 'selected' : ''; ?>>Thailand</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h3>Preferences</h3>
                            
                            <div class="form-check">
                                <input type="checkbox" id="newsletter" name="newsletter" class="form-check-input" 
                                       <?php echo ($guest_data['newsletter_subscribed'] ?? false) ? 'checked' : ''; ?>>
                                <label for="newsletter" class="form-check-label">
                                    Subscribe to our newsletter for exclusive offers and hotel updates
                                </label>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <a href="dashboard.php" class="btn btn-outline-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                            <button type="submit" class="btn btn-primary" id="updateBtn">
                                <i class="fas fa-save"></i> Save Changes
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

/* Profile Container */
.profile-container {
    padding: var(--space-12) 0;
}

.profile-grid {
    display: grid;
    grid-template-columns: 280px 1fr;
    gap: var(--space-12);
}

/* Profile Sidebar */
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

/* Account Info */
.account-info {
    background: var(--white);
    border: 1px solid var(--gray-200);
    border-radius: var(--border-radius-lg);
    padding: var(--space-6);
}

.account-stats h4 {
    color: var(--gray-900);
    margin-bottom: var(--space-4);
    font-size: var(--font-size-base);
}

.stat-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: var(--space-2) 0;
    border-bottom: 1px solid var(--gray-100);
}

.stat-item:last-child {
    border-bottom: none;
}

.stat-item .label {
    color: var(--gray-600);
    font-size: var(--font-size-sm);
}

.stat-item .value {
    color: var(--gray-900);
    font-weight: var(--font-weight-medium);
    font-size: var(--font-size-sm);
}

/* Profile Main */
.profile-main {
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

/* Form Sections */
.form-section {
    margin-bottom: var(--space-8);
    padding-bottom: var(--space-8);
    border-bottom: 1px solid var(--gray-100);
}

.form-section:last-child {
    border-bottom: none;
    margin-bottom: 0;
    padding-bottom: 0;
}

.form-section h3 {
    color: var(--gray-900);
    margin-bottom: var(--space-6);
    font-size: var(--font-size-lg);
    padding-left: var(--space-4);
    border-left: 3px solid var(--primary);
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: var(--space-4);
    margin-bottom: var(--space-6);
}

.form-group {
    margin-bottom: var(--space-6);
}

.form-group label {
    font-weight: var(--font-weight-medium);
    color: var(--gray-700);
    margin-bottom: var(--space-2);
    display: block;
}

.form-text {
    color: var(--gray-500);
    font-size: var(--font-size-xs);
    margin-top: var(--space-1);
    display: block;
}

.form-check {
    display: flex;
    align-items: flex-start;
    gap: var(--space-3);
    padding: var(--space-4);
    background: var(--gray-50);
    border-radius: var(--border-radius);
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
    color: var(--gray-700);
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
    .profile-grid {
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
    .form-row {
        grid-template-columns: 1fr;
    }
    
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
    .profile-container {
        padding: var(--space-8) 0;
    }
    
    .profile-main {
        padding: var(--space-6) var(--space-4);
    }
    
    .account-info {
        padding: var(--space-4);
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Form validation
    const form = document.querySelector('.profile-form');
    const updateBtn = document.getElementById('updateBtn');
    
    form.addEventListener('submit', function(e) {
        let isValid = true;
        
        // Clear previous errors
        document.querySelectorAll('.form-error').forEach(error => error.remove());
        
        // Validate required fields
        const requiredFields = [
            { input: document.getElementById('first_name'), message: 'First name is required', minLength: 2 },
            { input: document.getElementById('last_name'), message: 'Last name is required', minLength: 2 },
            { input: document.getElementById('email'), message: 'Valid email is required', type: 'email' },
            { input: document.getElementById('phone'), message: 'Valid phone number is required', type: 'phone' }
        ];
        
        requiredFields.forEach(field => {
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
        
        if (!isValid) {
            e.preventDefault();
        } else {
            // Show loading state
            updateBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
            updateBtn.disabled = true;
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
            if (error.parentNode) {
                error.remove();
            }
            input.style.borderColor = '';
        }, { once: true });
    }
    
    function isValidEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }
    
    function isValidPhone(phone) {
        const re = /^[\+]?[\d\s\-\(\)]+$/;
        return re.test(phone) && phone.replace(/\D/g, '').length >= 10;
    }
});
</script>

<?php include '../includes/footer.php'; ?>