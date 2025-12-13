<?php
/**
 * User Profile Management Page
 * 
 * Complete user profile with personal information, security settings, and preferences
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
$page_title = 'My Profile';
$page_subtitle = 'Manage your personal information and account settings';
$page_css = [];

// Initialize variables
$errors = [];
$success = '';
$user_data = [];

// Get real user data from database
$user_id = $_SESSION['user_id'];

// First, check if user_preferences table exists
$table_exists = false;
try {
    $check_table = $conn->query("SHOW TABLES LIKE 'user_preferences'");
    $table_exists = ($check_table->num_rows > 0);
} catch (Exception $e) {
    $table_exists = false;
}

if ($table_exists) {
    // Table exists, use JOIN query
    $user_query = "SELECT 
        u.*,
        up.birth_date,
        up.address,
        up.emergency_contact_name,
        up.emergency_contact_phone,
        up.department,
        up.position,
        up.hire_date,
        up.language,
        up.timezone,
        up.two_factor_enabled,
        up.email_notifications,
        up.sms_notifications
    FROM users u 
    LEFT JOIN user_preferences up ON u.id = up.user_id 
    WHERE u.id = ?";
} else {
    // Table doesn't exist, use users table only
    $user_query = "SELECT * FROM users WHERE id = ?";
}

$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $current_user = $result->fetch_assoc();
    
    // Set defaults for missing data
    $current_user['birth_date'] = $current_user['birth_date'] ?? '';
    $current_user['address'] = $current_user['address'] ?? '';
    $current_user['emergency_contact_name'] = $current_user['emergency_contact_name'] ?? '';
    $current_user['emergency_contact_phone'] = $current_user['emergency_contact_phone'] ?? '';
    $current_user['department'] = $current_user['department'] ?? ucfirst($current_user['role'] ?? 'Staff');
    $current_user['position'] = $current_user['position'] ?? ucfirst($current_user['role'] ?? 'Staff');
    $current_user['hire_date'] = $current_user['hire_date'] ?? ($current_user['created_at'] ?? date('Y-m-d'));
    $current_user['language'] = $current_user['language'] ?? 'English';
    $current_user['timezone'] = $current_user['timezone'] ?? 'Asia/Manila';
    $current_user['two_factor_enabled'] = $current_user['two_factor_enabled'] ?? 0;
    $current_user['email_notifications'] = $current_user['email_notifications'] ?? 1;
    $current_user['sms_notifications'] = $current_user['sms_notifications'] ?? 0;
    $current_user['profile_photo'] = $current_user['profile_picture'] ?? '';
} else {
    // Fallback if user not found (shouldn't happen)
    header("Location: " . AUTH_URL . "login.php");
    exit();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (verifyCSRFToken($csrf_token)) {
        switch ($_POST['action']) {
            case 'update_profile':
                // Validate and update profile information
                $first_name = sanitize($_POST['first_name'] ?? '');
                $last_name = sanitize($_POST['last_name'] ?? '');
                $email = sanitize($_POST['email'] ?? '');
                $phone = sanitize($_POST['phone'] ?? '');
                $birth_date = sanitize($_POST['birth_date'] ?? '');
                $address = sanitize($_POST['address'] ?? '');
                $position = sanitize($_POST['position'] ?? '');
                $department = sanitize($_POST['department'] ?? '');
                $emergency_contact_name = sanitize($_POST['emergency_contact_name'] ?? '');
                $emergency_contact_phone = sanitize($_POST['emergency_contact_phone'] ?? '');
                
                // Validate required fields
                if (empty($first_name) || empty($last_name) || empty($email)) {
                    $errors[] = "First name, last name, and email are required.";
                } else {
                    try {
                        // Update users table
                        $update_user_sql = "UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ? WHERE id = ?";
                        $stmt = $conn->prepare($update_user_sql);
                        $stmt->bind_param("ssssi", $first_name, $last_name, $email, $phone, $user_id);
                        $stmt->execute();
                        
                        // Update or insert user preferences (only if table exists)
                        if ($table_exists) {
                            $upsert_prefs_sql = "
                                INSERT INTO user_preferences 
                                (user_id, birth_date, address, position, department, emergency_contact_name, emergency_contact_phone) 
                                VALUES (?, ?, ?, ?, ?, ?, ?) 
                                ON DUPLICATE KEY UPDATE 
                                birth_date = VALUES(birth_date),
                                address = VALUES(address),
                                position = VALUES(position),
                                department = VALUES(department),
                                emergency_contact_name = VALUES(emergency_contact_name),
                                emergency_contact_phone = VALUES(emergency_contact_phone)
                            ";
                            
                            $stmt2 = $conn->prepare($upsert_prefs_sql);
                            $stmt2->bind_param("issssss", $user_id, $birth_date, $address, $position, $department, $emergency_contact_name, $emergency_contact_phone);
                            $stmt2->execute();
                        }
                        
                        // Update session data
                        $_SESSION['email'] = $email;
                        
                        // Update current_user array for display
                        $current_user['first_name'] = $first_name;
                        $current_user['last_name'] = $last_name;
                        $current_user['email'] = $email;
                        $current_user['phone'] = $phone;
                        $current_user['birth_date'] = $birth_date;
                        $current_user['address'] = $address;
                        $current_user['position'] = $position;
                        $current_user['department'] = $department;
                        $current_user['emergency_contact_name'] = $emergency_contact_name;
                        $current_user['emergency_contact_phone'] = $emergency_contact_phone;
                        
                        setFlashMessage("Profile information updated successfully!", 'success');
                        
                    } catch (Exception $e) {
                        $errors[] = "Error updating profile: " . $e->getMessage();
                    }
                }
                break;
                
            case 'update_preferences':
                // Update user preferences
                $language = sanitize($_POST['language'] ?? 'English');
                $timezone = sanitize($_POST['timezone'] ?? 'Asia/Manila');
                $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
                $sms_notifications = isset($_POST['sms_notifications']) ? 1 : 0;
                
                try {
                    // Update or insert user preferences (only if table exists)
                    if ($table_exists) {
                        $upsert_prefs_sql = "
                            INSERT INTO user_preferences 
                            (user_id, language, timezone, email_notifications, sms_notifications) 
                            VALUES (?, ?, ?, ?, ?) 
                            ON DUPLICATE KEY UPDATE 
                            language = VALUES(language),
                            timezone = VALUES(timezone),
                            email_notifications = VALUES(email_notifications),
                            sms_notifications = VALUES(sms_notifications)
                        ";
                        
                        $stmt = $conn->prepare($upsert_prefs_sql);
                        $stmt->bind_param("issii", $user_id, $language, $timezone, $email_notifications, $sms_notifications);
                        $stmt->execute();
                    }
                    
                    // Update current_user array for display
                    $current_user['language'] = $language;
                    $current_user['timezone'] = $timezone;
                    $current_user['email_notifications'] = $email_notifications;
                    $current_user['sms_notifications'] = $sms_notifications;
                    
                    setFlashMessage("Preferences updated successfully!", 'success');
                    
                } catch (Exception $e) {
                    $errors[] = "Error updating preferences: " . $e->getMessage();
                }
                break;
                
            case 'change_password':
                $current_password = $_POST['current_password'] ?? '';
                $new_password = $_POST['new_password'] ?? '';
                $confirm_password = $_POST['confirm_password'] ?? '';
                
                // Validate passwords
                if (empty($current_password)) {
                    $errors[] = "Current password is required.";
                } elseif (empty($new_password)) {
                    $errors[] = "New password is required.";
                } elseif (strlen($new_password) < 8) {
                    $errors[] = "New password must be at least 8 characters long.";
                } elseif ($new_password !== $confirm_password) {
                    $errors[] = "New passwords do not match.";
                } else {
                    try {
                        // Verify current password
                        $verify_sql = "SELECT password FROM users WHERE id = ?";
                        $stmt = $conn->prepare($verify_sql);
                        $stmt->bind_param("i", $user_id);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        
                        if ($result->num_rows > 0) {
                            $user_row = $result->fetch_assoc();
                            
                            if (password_verify($current_password, $user_row['password'])) {
                                // Current password is correct, update to new password
                                $hashed_new_password = password_hash($new_password, PASSWORD_DEFAULT);
                                
                                $update_sql = "UPDATE users SET password = ? WHERE id = ?";
                                $update_stmt = $conn->prepare($update_sql);
                                $update_stmt->bind_param("si", $hashed_new_password, $user_id);
                                
                                if ($update_stmt->execute()) {
                                    setFlashMessage("Password changed successfully!", 'success');
                                } else {
                                    $errors[] = "Error updating password. Please try again.";
                                }
                            } else {
                                $errors[] = "Current password is incorrect.";
                            }
                        } else {
                            $errors[] = "User not found.";
                        }
                    } catch (Exception $e) {
                        $errors[] = "Error changing password: " . $e->getMessage();
                    }
                }
                break;
                
            case 'toggle_2fa':
                try {
                    $new_2fa_status = $current_user['two_factor_enabled'] ? 0 : 1;
                    
                    // Update 2FA status in database (only if table exists)
                    if ($table_exists) {
                        $upsert_2fa_sql = "
                            INSERT INTO user_preferences 
                            (user_id, two_factor_enabled) 
                            VALUES (?, ?) 
                            ON DUPLICATE KEY UPDATE 
                            two_factor_enabled = VALUES(two_factor_enabled)
                        ";
                        
                        $stmt = $conn->prepare($upsert_2fa_sql);
                        $stmt->bind_param("ii", $user_id, $new_2fa_status);
                        $stmt->execute();
                    }
                    
                    // Update current_user array
                    $current_user['two_factor_enabled'] = $new_2fa_status;
                    $status = $new_2fa_status ? 'enabled' : 'disabled';
                    
                    setFlashMessage("Two-factor authentication {$status}.", 'success');
                } catch (Exception $e) {
                    $errors[] = "Error updating 2FA setting: " . $e->getMessage();
                }
                break;
                
            case 'upload_photo':
                // Handle photo upload
                if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
                    $upload_dir = '../../uploads/profiles/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    
                    // Validate file type
                    $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
                    $file_extension = strtolower(pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION));
                    
                    if (!in_array($file_extension, $allowed_types)) {
                        setFlashMessage("Only JPG, PNG, and GIF files are allowed.", 'error');
                    } elseif ($_FILES['profile_photo']['size'] > 5 * 1024 * 1024) { // 5MB limit
                        setFlashMessage("File size must be less than 5MB.", 'error');
                    } else {
                        try {
                            $new_filename = "profile_{$user_id}_" . time() . ".{$file_extension}";
                            $upload_path = $upload_dir . $new_filename;
                            
                            if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $upload_path)) {
                                // Delete old profile photo if exists
                                if (!empty($current_user['profile_photo'])) {
                                    $old_file = $upload_dir . $current_user['profile_photo'];
                                    if (file_exists($old_file)) {
                                        unlink($old_file);
                                    }
                                }
                                
                                // Update database
                                $update_photo_sql = "UPDATE users SET profile_picture = ? WHERE id = ?";
                                $stmt = $conn->prepare($update_photo_sql);
                                $stmt->bind_param("si", $new_filename, $user_id);
                                $stmt->execute();
                                
                                // Update current_user array and session
                                $current_user['profile_photo'] = $new_filename;
                                $current_user['profile_picture'] = $new_filename;
                                $_SESSION['profile_picture'] = $new_filename;
                                
                                setFlashMessage("Profile photo updated successfully!", 'success');
                            } else {
                                setFlashMessage("Failed to upload profile photo.", 'error');
                            }
                        } catch (Exception $e) {
                            $errors[] = "Error uploading photo: " . $e->getMessage();
                        }
                    }
                } else {
                    setFlashMessage("Please select a valid image file.", 'error');
                }
                break;
        }
    } else {
        setFlashMessage("Invalid security token.", 'error');
    }
    
    if (empty($errors)) {
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}

// Calculate account age
$account_age_days = floor((time() - strtotime($current_user['created_at'])) / (60 * 60 * 24));
$account_age_text = '';
if ($account_age_days < 30) {
    $account_age_text = $account_age_days . ' days';
} elseif ($account_age_days < 365) {
    $account_age_text = floor($account_age_days / 30) . ' months';
} else {
    $account_age_text = floor($account_age_days / 365) . ' years';
}

// Set header actions - simplified
$header_actions = '
    <div style="display: flex; gap: var(--space-3);">
        <span style="color: var(--gray-600); font-size: var(--font-size-sm);">
            Last updated: ' . formatDate($current_user['updated_at'] ?? $current_user['created_at'], 'M d, Y g:i A') . '
        </span>
    </div>
';

// Include header
include '../../includes/header.php';
?>

<!-- Page Content -->
<div style="padding: var(--space-8);">
    
    <!-- Profile Header -->
    <div class="card" style="margin-bottom: var(--space-6);">
        <div style="padding: var(--space-6);">
            <div style="display: flex; align-items: center; gap: var(--space-6); flex-wrap: wrap;">
                <!-- Profile Photo -->
                <div style="position: relative;">
                    <div style="width: 120px; height: 120px; border-radius: 50%; background: linear-gradient(135deg, var(--primary), var(--secondary)); display: flex; align-items: center; justify-content: center; color: white; font-size: var(--font-size-3xl); font-weight: var(--font-weight-bold); overflow: hidden;">
                        <?php if ($current_user['profile_photo']): ?>
                            <img src="../../uploads/profiles/<?php echo htmlspecialchars($current_user['profile_photo'], ENT_QUOTES, 'UTF-8'); ?>" 
                                 alt="Profile Photo" style="width: 100%; height: 100%; object-fit: cover;">
                        <?php else: ?>
                            <?php echo strtoupper(substr($current_user['first_name'], 0, 1) . substr($current_user['last_name'], 0, 1)); ?>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Upload Photo Button -->
                    <form method="POST" enctype="multipart/form-data" style="position: absolute; bottom: 0; right: 0;">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="action" value="upload_photo">
                        <input type="file" name="profile_photo" id="profile_photo" accept="image/*" style="display: none;" onchange="this.form.submit()">
                        <button type="button" onclick="document.getElementById('profile_photo').click()" 
                                class="btn btn-primary btn-sm" style="border-radius: 50%; width: 35px; height: 35px; padding: 0;">
                            <i class="fas fa-camera"></i>
                        </button>
                    </form>
                </div>
                
                <!-- User Info -->
                <div style="flex: 1;">
                    <h2 style="margin: 0; margin-bottom: var(--space-2); color: var(--gray-900);">
                        <?php echo htmlspecialchars($current_user['first_name'] . ' ' . $current_user['last_name'], ENT_QUOTES, 'UTF-8'); ?>
                    </h2>
                    <p style="margin: 0; margin-bottom: var(--space-1); color: var(--gray-600); font-size: var(--font-size-lg);">
                        <?php echo htmlspecialchars($current_user['position'], ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                    <p style="margin: 0; margin-bottom: var(--space-3); color: var(--gray-500);">
                        <?php echo htmlspecialchars($current_user['department'], ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                    
                    <div style="display: flex; gap: var(--space-4); flex-wrap: wrap;">
                        <div style="display: flex; align-items: center; gap: var(--space-2);">
                            <i class="fas fa-envelope" style="color: var(--gray-400);"></i>
                            <span><?php echo htmlspecialchars($current_user['email'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <div style="display: flex; align-items: center; gap: var(--space-2);">
                            <i class="fas fa-phone" style="color: var(--gray-400);"></i>
                            <span><?php echo htmlspecialchars($current_user['phone'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <div style="display: flex; align-items: center; gap: var(--space-2);">
                            <i class="fas fa-calendar" style="color: var(--gray-400);"></i>
                            <span>Member for <?php echo $account_age_text; ?></span>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Stats -->
                <div style="text-align: center;">
                    <div style="background: var(--gray-50); padding: var(--space-4); border-radius: var(--radius-lg); min-width: 120px;">
                        <div style="font-size: var(--font-size-2xl); font-weight: var(--font-weight-bold); color: var(--primary); margin-bottom: var(--space-1);">
                            <?php echo formatDate($current_user['last_login'], 'M d'); ?>
                        </div>
                        <div style="font-size: var(--font-size-sm); color: var(--gray-600);">Last Login</div>
                        <div style="font-size: var(--font-size-xs); color: var(--gray-500); margin-top: var(--space-1);">
                            <?php echo formatDate($current_user['last_login'], 'h:i A'); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Profile Tabs -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: var(--space-6);">
        
        <!-- Personal Information -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-user"></i>
                    Personal Information
                </h3>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="update_profile">
                
                <div style="padding: var(--space-6); display: grid; gap: var(--space-4);">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-4);">
                        <div class="form-group">
                            <label for="first_name" class="form-label">First Name <span style="color: var(--danger);">*</span></label>
                            <input type="text" id="first_name" name="first_name" class="form-input" 
                                   value="<?php echo htmlspecialchars($current_user['first_name'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="last_name" class="form-label">Last Name <span style="color: var(--danger);">*</span></label>
                            <input type="text" id="last_name" name="last_name" class="form-input" 
                                   value="<?php echo htmlspecialchars($current_user['last_name'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="email" class="form-label">Email Address <span style="color: var(--danger);">*</span></label>
                        <input type="email" id="email" name="email" class="form-input" 
                               value="<?php echo htmlspecialchars($current_user['email'], ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-4);">
                        <div class="form-group">
                            <label for="phone" class="form-label">Phone Number</label>
                            <input type="tel" id="phone" name="phone" class="form-input" 
                                   value="<?php echo htmlspecialchars($current_user['phone'], ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="form-group">
                            <label for="birth_date" class="form-label">Birth Date</label>
                            <input type="date" id="birth_date" name="birth_date" class="form-input" 
                                   value="<?php echo htmlspecialchars($current_user['birth_date'], ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="address" class="form-label">Address</label>
                        <textarea id="address" name="address" class="form-textarea" rows="2"><?php echo htmlspecialchars($current_user['address'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-4);">
                        <div class="form-group">
                            <label for="position" class="form-label">Position</label>
                            <input type="text" id="position" name="position" class="form-input" 
                                   value="<?php echo htmlspecialchars($current_user['position'], ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="form-group">
                            <label for="department" class="form-label">Department</label>
                            <select id="department" name="department" class="form-select">
                                <option value="Administration" <?php echo $current_user['department'] === 'Administration' ? 'selected' : ''; ?>>Administration</option>
                                <option value="Front Desk" <?php echo $current_user['department'] === 'Front Desk' ? 'selected' : ''; ?>>Front Desk</option>
                                <option value="Housekeeping" <?php echo $current_user['department'] === 'Housekeeping' ? 'selected' : ''; ?>>Housekeeping</option>
                                <option value="Maintenance" <?php echo $current_user['department'] === 'Maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                                <option value="Finance" <?php echo $current_user['department'] === 'Finance' ? 'selected' : ''; ?>>Finance</option>
                                <option value="Food & Beverage" <?php echo $current_user['department'] === 'Food & Beverage' ? 'selected' : ''; ?>>Food & Beverage</option>
                            </select>
                        </div>
                    </div>
                    
                    <h4 style="margin: var(--space-4) 0 var(--space-2) 0; color: var(--gray-700); font-size: var(--font-size-lg);">
                        Emergency Contact
                    </h4>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-4);">
                        <div class="form-group">
                            <label for="emergency_contact_name" class="form-label">Emergency Contact Name</label>
                            <input type="text" id="emergency_contact_name" name="emergency_contact_name" class="form-input" 
                                   value="<?php echo htmlspecialchars($current_user['emergency_contact_name'], ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="form-group">
                            <label for="emergency_contact_phone" class="form-label">Emergency Contact Phone</label>
                            <input type="tel" id="emergency_contact_phone" name="emergency_contact_phone" class="form-input" 
                                   value="<?php echo htmlspecialchars($current_user['emergency_contact_phone'], ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                    </div>
                </div>
                
                <div style="padding: 0 var(--space-6) var(--space-6) var(--space-6);">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Personal Information
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Account & Security -->
        <div>
            <!-- Preferences -->
            <div class="card" style="margin-bottom: var(--space-6);">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-cog"></i>
                        Preferences & Settings
                    </h3>
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="update_preferences">
                    
                    <div style="padding: var(--space-6); display: grid; gap: var(--space-4);">
                        <div class="form-group">
                            <label for="language" class="form-label">Language</label>
                            <select id="language" name="language" class="form-select">
                                <option value="English" <?php echo $current_user['language'] === 'English' ? 'selected' : ''; ?>>English</option>
                                <option value="Filipino" <?php echo $current_user['language'] === 'Filipino' ? 'selected' : ''; ?>>Filipino</option>
                                <option value="Cebuano" <?php echo $current_user['language'] === 'Cebuano' ? 'selected' : ''; ?>>Cebuano</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="timezone" class="form-label">Timezone</label>
                            <select id="timezone" name="timezone" class="form-select">
                                <option value="Asia/Manila" <?php echo $current_user['timezone'] === 'Asia/Manila' ? 'selected' : ''; ?>>Asia/Manila (GMT+8)</option>
                                <option value="Asia/Singapore" <?php echo $current_user['timezone'] === 'Asia/Singapore' ? 'selected' : ''; ?>>Asia/Singapore (GMT+8)</option>
                                <option value="Asia/Tokyo" <?php echo $current_user['timezone'] === 'Asia/Tokyo' ? 'selected' : ''; ?>>Asia/Tokyo (GMT+9)</option>
                                <option value="America/New_York" <?php echo $current_user['timezone'] === 'America/New_York' ? 'selected' : ''; ?>>America/New_York (GMT-5)</option>
                            </select>
                        </div>
                        
                        <div style="border-top: 1px solid var(--gray-200); padding-top: var(--space-4);">
                            <h4 style="margin: 0 0 var(--space-3) 0; color: var(--gray-700); font-size: var(--font-size-lg);">
                                Notifications
                            </h4>
                            
                            <div style="display: flex; align-items: center; justify-content: space-between; padding: var(--space-3) 0;">
                                <div>
                                    <div style="font-weight: var(--font-weight-medium);">Email Notifications</div>
                                    <div style="font-size: var(--font-size-sm); color: var(--gray-600);">Receive notifications via email</div>
                                </div>
                                <input type="checkbox" name="email_notifications" value="1" 
                                       <?php echo $current_user['email_notifications'] ? 'checked' : ''; ?> class="form-checkbox">
                            </div>
                            
                            <div style="display: flex; align-items: center; justify-content: space-between; padding: var(--space-3) 0;">
                                <div>
                                    <div style="font-weight: var(--font-weight-medium);">SMS Notifications</div>
                                    <div style="font-size: var(--font-size-sm); color: var(--gray-600);">Receive notifications via SMS</div>
                                </div>
                                <input type="checkbox" name="sms_notifications" value="1" 
                                       <?php echo $current_user['sms_notifications'] ? 'checked' : ''; ?> class="form-checkbox">
                            </div>
                        </div>
                    </div>
                    
                    <div style="padding: 0 var(--space-6) var(--space-6) var(--space-6);">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Preferences
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Security -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-shield-alt"></i>
                        Security & Privacy
                    </h3>
                </div>
                
                <div style="padding: var(--space-6);">
                    <!-- Two-Factor Authentication -->
                    <div style="display: flex; align-items: center; justify-content: space-between; padding: var(--space-4) 0; border-bottom: 1px solid var(--gray-200);">
                        <div>
                            <div style="font-weight: var(--font-weight-medium); margin-bottom: var(--space-1);">Two-Factor Authentication</div>
                            <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                                Add an extra layer of security to your account
                            </div>
                            <div style="margin-top: var(--space-1);">
                                <span class="badge <?php echo $current_user['two_factor_enabled'] ? 'badge-success' : 'badge-outline'; ?>">
                                    <?php echo $current_user['two_factor_enabled'] ? 'Enabled' : 'Disabled'; ?>
                                </span>
                            </div>
                        </div>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="action" value="toggle_2fa">
                            <button type="submit" class="btn btn-outline btn-sm">
                                <?php echo $current_user['two_factor_enabled'] ? 'Disable' : 'Enable'; ?>
                            </button>
                        </form>
                    </div>
                    
                    <!-- Change Password -->
                    <div style="padding: var(--space-4) 0;">
                        <div style="font-weight: var(--font-weight-medium); margin-bottom: var(--space-3);">Change Password</div>
                        
                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="action" value="change_password">
                            
                            <div style="display: grid; gap: var(--space-3);">
                                <div class="form-group">
                                    <label for="current_password" class="form-label">Current Password</label>
                                    <input type="password" id="current_password" name="current_password" class="form-input" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="new_password" class="form-label">New Password</label>
                                    <input type="password" id="new_password" name="new_password" class="form-input" 
                                           minlength="8" required>
                                    <p style="font-size: var(--font-size-xs); color: var(--gray-500); margin-top: var(--space-1);">
                                        Minimum 8 characters with uppercase, lowercase, numbers, and symbols
                                    </p>
                                </div>
                                
                                <div class="form-group">
                                    <label for="confirm_password" class="form-label">Confirm New Password</label>
                                    <input type="password" id="confirm_password" name="confirm_password" class="form-input" 
                                           minlength="8" required>
                                </div>
                                
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-key"></i> Change Password
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Account Information -->
    <div class="card" style="margin-top: var(--space-6);">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-info-circle"></i>
                Account Information
            </h3>
        </div>
        <div style="padding: var(--space-6);">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: var(--space-6);">
                <div>
                    <div style="color: var(--gray-500); font-size: var(--font-size-sm); margin-bottom: var(--space-1);">Username</div>
                    <div style="font-weight: var(--font-weight-medium);"><?php echo htmlspecialchars($current_user['username'], ENT_QUOTES, 'UTF-8'); ?></div>
                </div>
                <div>
                    <div style="color: var(--gray-500); font-size: var(--font-size-sm); margin-bottom: var(--space-1);">Account Created</div>
                    <div style="font-weight: var(--font-weight-medium);"><?php echo formatDate($current_user['created_at'], 'F j, Y'); ?></div>
                </div>
                <div>
                    <div style="color: var(--gray-500); font-size: var(--font-size-sm); margin-bottom: var(--space-1);">Hire Date</div>
                    <div style="font-weight: var(--font-weight-medium);"><?php echo formatDate($current_user['hire_date'], 'F j, Y'); ?></div>
                </div>
                <div>
                    <div style="color: var(--gray-500); font-size: var(--font-size-sm); margin-bottom: var(--space-1);">Last Login</div>
                    <div style="font-weight: var(--font-weight-medium);"><?php echo formatDate($current_user['last_login'], 'F j, Y g:i A'); ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript -->
<script>

// Password confirmation validation
document.getElementById('confirm_password').addEventListener('input', function() {
    const newPassword = document.getElementById('new_password').value;
    const confirmPassword = this.value;
    
    if (confirmPassword && newPassword !== confirmPassword) {
        this.setCustomValidity('Passwords do not match');
    } else {
        this.setCustomValidity('');
    }
});

// Form auto-save for drafts
let autoSaveTimer;
function autoSaveProfile() {
    clearTimeout(autoSaveTimer);
    autoSaveTimer = setTimeout(() => {
        const forms = document.querySelectorAll('form');
        const draftData = {};
        
        forms.forEach((form, index) => {
            const formData = new FormData(form);
            const formObject = {};
            for (let [key, value] of formData.entries()) {
                if (key !== 'csrf_token' && key !== 'action' && !key.includes('password')) {
                    formObject[key] = value;
                }
            }
            if (Object.keys(formObject).length > 0) {
                draftData[`form_${index}`] = formObject;
            }
        });
        
        if (Object.keys(draftData).length > 0) {
            localStorage.setItem('profile_draft', JSON.stringify(draftData));
        }
    }, 2000);
}

// Add auto-save listeners
document.addEventListener('DOMContentLoaded', function() {
    const inputs = document.querySelectorAll('input:not([type="password"]), select, textarea');
    inputs.forEach(input => {
        input.addEventListener('input', autoSaveProfile);
        input.addEventListener('change', autoSaveProfile);
    });
    
    // Clear draft on successful submission
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', () => {
            localStorage.removeItem('profile_draft');
        });
    });
});
</script>

<?php include '../../includes/footer.php'; ?>