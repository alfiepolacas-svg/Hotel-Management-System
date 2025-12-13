<?php
/**
 * Add New Guest Page
 * 
 * Form to register new hotel guests
 */

// Define admin access constant
define('ADMIN_ACCESS', true);

// Load configuration and dependencies
require_once '../../config/constants.php';
require_once '../../config/database.php';
require_once '../../config/navigation.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/functions.php';

// Page configuration
$page_title = 'Add New Guest';
$page_subtitle = 'Register a new hotel guest';
$page_css = [];

// Initialize variables
$errors = [];
$form_data = [
    'first_name' => '',
    'last_name' => '',
    'email' => '',
    'phone' => '',
    'address' => '',
    'id_type' => '',
    'id_number' => '',
    'nationality' => '',
    'date_of_birth' => '',
    'gender' => '',
    'notes' => ''
];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get and sanitize form data
    foreach ($form_data as $key => $default) {
        $form_data[$key] = isset($_POST[$key]) ? sanitize($_POST[$key]) : $default;
    }
    
    // Verify CSRF token
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verifyCSRFToken($csrf_token)) {
        $errors[] = "Invalid form submission. Please try again.";
    }
    
    // Validation
    if (empty($form_data['first_name'])) {
        $errors[] = "First name is required.";
    }
    
    if (empty($form_data['last_name'])) {
        $errors[] = "Last name is required.";
    }
    
    if (empty($form_data['email'])) {
        $errors[] = "Email is required.";
    } elseif (!validateEmail($form_data['email'])) {
        $errors[] = "Please enter a valid email address.";
    }
    
    if (empty($form_data['phone'])) {
        $errors[] = "Phone number is required.";
    }
    
    if (!empty($form_data['date_of_birth'])) {
        $birth_date = DateTime::createFromFormat('Y-m-d', $form_data['date_of_birth']);
        if (!$birth_date) {
            $errors[] = "Please enter a valid date of birth.";
        } else {
            $today = new DateTime();
            $age = $today->diff($birth_date)->y;
            if ($age < 18) {
                $errors[] = "Guest must be at least 18 years old.";
            } elseif ($age > 120) {
                $errors[] = "Please enter a valid date of birth.";
            }
        }
    }
    
    // Check for duplicate email
    if (empty($errors)) {
        $check_stmt = $conn->prepare("SELECT id FROM guests WHERE email = ?");
        $check_stmt->bind_param("s", $form_data['email']);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $errors[] = "A guest with this email address already exists.";
        }
        $check_stmt->close();
    }
    
    // If no errors, insert the guest
    if (empty($errors)) {
        $insert_stmt = $conn->prepare("
            INSERT INTO guests (
                first_name, last_name, email, phone, address, 
                id_type, id_number, nationality, date_of_birth, 
                gender, notes
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $insert_stmt->bind_param(
            "sssssssssss",
            $form_data['first_name'],
            $form_data['last_name'],
            $form_data['email'],
            $form_data['phone'],
            $form_data['address'],
            $form_data['id_type'],
            $form_data['id_number'],
            $form_data['nationality'],
            $form_data['date_of_birth'] ?: null,
            $form_data['gender'],
            $form_data['notes']
        );
        
        if ($insert_stmt->execute()) {
            $guest_id = $insert_stmt->insert_id;
            $insert_stmt->close();
            
            // Redirect with success message
            setFlashMessage("Guest '{$form_data['first_name']} {$form_data['last_name']}' has been added successfully!", 'success');
            header("Location: view.php?id={$guest_id}");
            exit();
        } else {
            $errors[] = "Failed to add guest. Please try again.";
            $insert_stmt->close();
        }
    }
}

// Generate CSRF token
$csrf_token = generateCSRFToken();

// Set header actions
$header_actions = '
    <a href="index.php" class="btn btn-outline">
        <i class="fas fa-arrow-left"></i> Back to Guests
    </a>
';

// Include header
include '../../includes/header.php';
?>

<!-- Page Content -->
<div style="padding: var(--space-8);">
    <div style="max-width: 800px; margin: 0 auto;">
        <!-- Guest Registration Form -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-user-plus" style="color: var(--primary); margin-right: var(--space-2);"></i>
                    Guest Information
                </h3>
                <p class="card-subtitle">Enter the guest's personal and contact information</p>
            </div>
            
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                
                <!-- Basic Information -->
                <div style="margin-bottom: var(--space-8);">
                    <h4 style="color: var(--gray-700); margin-bottom: var(--space-4); padding-bottom: var(--space-2); border-bottom: 1px solid var(--gray-200);">
                        <i class="fas fa-user" style="margin-right: var(--space-2);"></i>
                        Personal Information
                    </h4>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-6);">
                        <div class="form-group">
                            <label for="first_name" class="form-label">First Name *</label>
                            <input type="text" id="first_name" name="first_name" class="form-input" 
                                   value="<?php echo htmlspecialchars($form_data['first_name'], ENT_QUOTES, 'UTF-8'); ?>" 
                                   placeholder="Enter first name" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="last_name" class="form-label">Last Name *</label>
                            <input type="text" id="last_name" name="last_name" class="form-input" 
                                   value="<?php echo htmlspecialchars($form_data['last_name'], ENT_QUOTES, 'UTF-8'); ?>" 
                                   placeholder="Enter last name" required>
                        </div>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-6);">
                        <div class="form-group">
                            <label for="email" class="form-label">Email Address *</label>
                            <input type="email" id="email" name="email" class="form-input" 
                                   value="<?php echo htmlspecialchars($form_data['email'], ENT_QUOTES, 'UTF-8'); ?>" 
                                   placeholder="Enter email address" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone" class="form-label">Phone Number *</label>
                            <input type="tel" id="phone" name="phone" class="form-input" 
                                   value="<?php echo htmlspecialchars($form_data['phone'], ENT_QUOTES, 'UTF-8'); ?>" 
                                   placeholder="Enter phone number" required>
                        </div>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: var(--space-6);">
                        <div class="form-group">
                            <label for="date_of_birth" class="form-label">Date of Birth</label>
                            <input type="date" id="date_of_birth" name="date_of_birth" class="form-input" 
                                   value="<?php echo htmlspecialchars($form_data['date_of_birth'], ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="gender" class="form-label">Gender</label>
                            <select id="gender" name="gender" class="form-select">
                                <option value="">Select Gender</option>
                                <option value="Male" <?php echo $form_data['gender'] === 'Male' ? 'selected' : ''; ?>>Male</option>
                                <option value="Female" <?php echo $form_data['gender'] === 'Female' ? 'selected' : ''; ?>>Female</option>
                                <option value="Other" <?php echo $form_data['gender'] === 'Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="nationality" class="form-label">Nationality</label>
                            <input type="text" id="nationality" name="nationality" class="form-input" 
                                   value="<?php echo htmlspecialchars($form_data['nationality'], ENT_QUOTES, 'UTF-8'); ?>" 
                                   placeholder="Enter nationality">
                        </div>
                    </div>
                </div>
                
                <!-- Contact Information -->
                <div style="margin-bottom: var(--space-8);">
                    <h4 style="color: var(--gray-700); margin-bottom: var(--space-4); padding-bottom: var(--space-2); border-bottom: 1px solid var(--gray-200);">
                        <i class="fas fa-map-marker-alt" style="margin-right: var(--space-2);"></i>
                        Address Information
                    </h4>
                    
                    <div class="form-group">
                        <label for="address" class="form-label">Address</label>
                        <textarea id="address" name="address" class="form-textarea" rows="3" 
                                  placeholder="Enter complete address"><?php echo htmlspecialchars($form_data['address'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>
                </div>
                
                <!-- Identification -->
                <div style="margin-bottom: var(--space-8);">
                    <h4 style="color: var(--gray-700); margin-bottom: var(--space-4); padding-bottom: var(--space-2); border-bottom: 1px solid var(--gray-200);">
                        <i class="fas fa-id-card" style="margin-right: var(--space-2);"></i>
                        Identification
                    </h4>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-6);">
                        <div class="form-group">
                            <label for="id_type" class="form-label">ID Type</label>
                            <select id="id_type" name="id_type" class="form-select">
                                <option value="">Select ID Type</option>
                                <option value="Passport" <?php echo $form_data['id_type'] === 'Passport' ? 'selected' : ''; ?>>Passport</option>
                                <option value="Driver License" <?php echo $form_data['id_type'] === 'Driver License' ? 'selected' : ''; ?>>Driver's License</option>
                                <option value="National ID" <?php echo $form_data['id_type'] === 'National ID' ? 'selected' : ''; ?>>National ID</option>
                                <option value="SSS ID" <?php echo $form_data['id_type'] === 'SSS ID' ? 'selected' : ''; ?>>SSS ID</option>
                                <option value="UMID" <?php echo $form_data['id_type'] === 'UMID' ? 'selected' : ''; ?>>UMID</option>
                                <option value="Other" <?php echo $form_data['id_type'] === 'Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="id_number" class="form-label">ID Number</label>
                            <input type="text" id="id_number" name="id_number" class="form-input" 
                                   value="<?php echo htmlspecialchars($form_data['id_number'], ENT_QUOTES, 'UTF-8'); ?>" 
                                   placeholder="Enter ID number">
                        </div>
                    </div>
                </div>
                
                <!-- Additional Notes -->
                <div style="margin-bottom: var(--space-8);">
                    <h4 style="color: var(--gray-700); margin-bottom: var(--space-4); padding-bottom: var(--space-2); border-bottom: 1px solid var(--gray-200);">
                        <i class="fas fa-sticky-note" style="margin-right: var(--space-2);"></i>
                        Additional Information
                    </h4>
                    
                    <div class="form-group">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea id="notes" name="notes" class="form-textarea" rows="4" 
                                  placeholder="Any additional notes about the guest (preferences, special requests, etc.)"><?php echo htmlspecialchars($form_data['notes'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                        <div class="form-help">Optional: Add any special preferences or notes about the guest</div>
                    </div>
                </div>
                
                <!-- Form Actions -->
                <div class="card-footer">
                    <a href="index.php" class="btn btn-outline">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Add Guest
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Auto-focus first input -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const firstNameInput = document.getElementById('first_name');
    if (firstNameInput) {
        firstNameInput.focus();
    }
    
    // Phone number formatting (basic)
    const phoneInput = document.getElementById('phone');
    if (phoneInput) {
        phoneInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 0) {
                if (value.length <= 3) {
                    value = value;
                } else if (value.length <= 6) {
                    value = value.substring(0, 3) + '-' + value.substring(3);
                } else {
                    value = value.substring(0, 3) + '-' + value.substring(3, 6) + '-' + value.substring(6, 10);
                }
            }
            e.target.value = value;
        });
    }
});
</script>

<?php include '../../includes/footer.php'; ?>