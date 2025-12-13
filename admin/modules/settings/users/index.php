<?php
/**
 * User Management Settings Page
 * 
 * Complete user management with roles, permissions, and user operations
 */

// Define admin access constant
define('ADMIN_ACCESS', true);

// Load configuration and dependencies
require_once '../../../config/constants.php';
require_once '../../../config/database.php';
require_once '../../../config/navigation.php';
require_once '../../../includes/auth_check.php';
require_once '../../../includes/functions.php';

// Page configuration
$page_title = 'User Management';
$page_subtitle = 'Manage system users, roles, and permissions';
$page_css = [];

// Initialize variables
$errors = [];
$success = '';
$users = [];
$stats = [];

// Get user statistics
try {
    $stats_query = "
        SELECT 
            COUNT(*) as total_users,
            SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_users,
            SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admin_count,
            SUM(CASE WHEN role = 'manager' THEN 1 ELSE 0 END) as manager_count,
            SUM(CASE WHEN role = 'staff' THEN 1 ELSE 0 END) as staff_count,
            SUM(CASE WHEN last_login >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as active_last_30_days
        FROM users
    ";
    $stats_result = $conn->query($stats_query);
    if ($stats_result) {
        $stats = $stats_result->fetch_assoc();
    }
} catch (Exception $e) {
    $errors[] = "Error getting user statistics: " . $e->getMessage();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (verifyCSRFToken($csrf_token)) {
        switch ($_POST['action']) {
            case 'create_user':
                $username = sanitize($_POST['username'] ?? '');
                $email = sanitize($_POST['email'] ?? '');
                $first_name = sanitize($_POST['first_name'] ?? '');
                $last_name = sanitize($_POST['last_name'] ?? '');
                $phone = sanitize($_POST['phone'] ?? '');
                $role = sanitize($_POST['role'] ?? '');
                $password = $_POST['password'] ?? '';
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                // Validate inputs
                if (empty($username) || empty($email) || empty($first_name) || empty($last_name) || empty($password) || empty($role)) {
                    $errors[] = "All required fields must be filled.";
                } elseif (strlen($password) < 8) {
                    $errors[] = "Password must be at least 8 characters long.";
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = "Invalid email address.";
                } elseif (!in_array($role, ['admin', 'manager', 'staff'])) {
                    $errors[] = "Invalid role selected.";
                } else {
                    try {
                        // Check if username or email exists
                        $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
                        $check_stmt->bind_param("ss", $username, $email);
                        $check_stmt->execute();
                        
                        if ($check_stmt->get_result()->num_rows > 0) {
                            $errors[] = "Username or email already exists.";
                        } else {
                            // Create new user
                            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                            $insert_stmt = $conn->prepare("
                                INSERT INTO users 
                                (username, email, password, first_name, last_name, phone, role, is_active, created_at) 
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
                            ");
                            $insert_stmt->bind_param("sssssssi", $username, $email, $hashed_password, $first_name, $last_name, $phone, $role, $is_active);
                            
                            if ($insert_stmt->execute()) {
                                setFlashMessage("User '{$username}' created successfully!", 'success');
                            } else {
                                $errors[] = "Failed to create user: " . $conn->error;
                            }
                            $insert_stmt->close();
                        }
                        $check_stmt->close();
                    } catch (Exception $e) {
                        $errors[] = "Error creating user: " . $e->getMessage();
                    }
                }
                break;
                
            case 'update_user':
                $user_id = (int)($_POST['user_id'] ?? 0);
                $email = sanitize($_POST['email'] ?? '');
                $first_name = sanitize($_POST['first_name'] ?? '');
                $last_name = sanitize($_POST['last_name'] ?? '');
                $phone = sanitize($_POST['phone'] ?? '');
                $role = sanitize($_POST['role'] ?? '');
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                if ($user_id > 0 && !empty($email) && !empty($first_name) && !empty($last_name) && !empty($role)) {
                    try {
                        $update_stmt = $conn->prepare("
                            UPDATE users 
                            SET email = ?, first_name = ?, last_name = ?, phone = ?, role = ?, is_active = ?, updated_at = NOW() 
                            WHERE id = ?
                        ");
                        $update_stmt->bind_param("ssssiii", $email, $first_name, $last_name, $phone, $role, $is_active, $user_id);
                        
                        if ($update_stmt->execute()) {
                            setFlashMessage("User updated successfully!", 'success');
                        } else {
                            $errors[] = "Failed to update user: " . $conn->error;
                        }
                        $update_stmt->close();
                    } catch (Exception $e) {
                        $errors[] = "Error updating user: " . $e->getMessage();
                    }
                } else {
                    $errors[] = "Invalid user data provided.";
                }
                break;
                
            case 'reset_password':
                $user_id = (int)($_POST['user_id'] ?? 0);
                $new_password = $_POST['new_password'] ?? '';
                
                if ($user_id > 0 && strlen($new_password) >= 8) {
                    try {
                        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                        $reset_stmt = $conn->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
                        $reset_stmt->bind_param("si", $hashed_password, $user_id);
                        
                        if ($reset_stmt->execute()) {
                            setFlashMessage("Password reset successfully!", 'success');
                        } else {
                            $errors[] = "Failed to reset password: " . $conn->error;
                        }
                        $reset_stmt->close();
                    } catch (Exception $e) {
                        $errors[] = "Error resetting password: " . $e->getMessage();
                    }
                } else {
                    $errors[] = "Invalid user ID or password too short.";
                }
                break;
                
            case 'delete_user':
                $user_id = (int)($_POST['user_id'] ?? 0);
                
                // Prevent deleting own account
                if ($user_id == $_SESSION['user_id']) {
                    $errors[] = "You cannot delete your own account.";
                } elseif ($user_id > 0) {
                    try {
                        $delete_stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
                        $delete_stmt->bind_param("i", $user_id);
                        
                        if ($delete_stmt->execute()) {
                            if ($delete_stmt->affected_rows > 0) {
                                setFlashMessage("User deleted successfully!", 'success');
                            } else {
                                $errors[] = "User not found or could not be deleted.";
                            }
                        } else {
                            $errors[] = "Failed to delete user: " . $conn->error;
                        }
                        $delete_stmt->close();
                    } catch (Exception $e) {
                        $errors[] = "Error deleting user: " . $e->getMessage();
                    }
                } else {
                    $errors[] = "Invalid user ID provided.";
                }
                break;
                
            case 'bulk_action':
                $action = sanitize($_POST['bulk_action'] ?? '');
                $selected_users = $_POST['selected_users'] ?? [];
                
                if (!empty($selected_users) && in_array($action, ['activate', 'deactivate', 'delete'])) {
                    $user_ids = array_map('intval', $selected_users);
                    $user_ids = array_filter($user_ids, function($id) { return $id > 0 && $id != $_SESSION['user_id']; }); // Exclude own ID
                    
                    if (!empty($user_ids)) {
                        try {
                            $ids_placeholder = str_repeat('?,', count($user_ids) - 1) . '?';
                            
                            switch ($action) {
                                case 'activate':
                                    $bulk_stmt = $conn->prepare("UPDATE users SET is_active = 1, updated_at = NOW() WHERE id IN ({$ids_placeholder})");
                                    break;
                                case 'deactivate':
                                    $bulk_stmt = $conn->prepare("UPDATE users SET is_active = 0, updated_at = NOW() WHERE id IN ({$ids_placeholder})");
                                    break;
                                case 'delete':
                                    $bulk_stmt = $conn->prepare("DELETE FROM users WHERE id IN ({$ids_placeholder})");
                                    break;
                            }
                            
                            $bulk_stmt->bind_param(str_repeat('i', count($user_ids)), ...$user_ids);
                            
                            if ($bulk_stmt->execute()) {
                                $affected = $bulk_stmt->affected_rows;
                                setFlashMessage("Bulk action completed! {$affected} users {$action}d.", 'success');
                            } else {
                                $errors[] = "Failed to perform bulk action: " . $conn->error;
                            }
                            $bulk_stmt->close();
                        } catch (Exception $e) {
                            $errors[] = "Error performing bulk action: " . $e->getMessage();
                        }
                    }
                } else {
                    $errors[] = "Invalid bulk action or no users selected.";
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

// Get all users
try {
    $users_query = "
        SELECT id, username, email, first_name, last_name, phone, role, is_active, last_login, created_at, updated_at
        FROM users 
        ORDER BY created_at DESC
    ";
    $users_result = $conn->query($users_query);
    if ($users_result) {
        while ($row = $users_result->fetch_assoc()) {
            $users[] = $row;
        }
    }
} catch (Exception $e) {
    $errors[] = "Error fetching users: " . $e->getMessage();
}

// Set header actions
$header_actions = '
    <div style="display: flex; gap: var(--space-3);">
        <button class="btn btn-primary" onclick="showCreateUserModal()">
            <i class="fas fa-user-plus"></i> Add New User
        </button>
        <button class="btn btn-outline" onclick="exportUsers()">
            <i class="fas fa-download"></i> Export Users
        </button>
    </div>
';

// Include header
include '../../../includes/header.php';
?>

<!-- Page Content -->
<div style="padding: var(--space-8);">
    
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <h4><i class="fas fa-exclamation-triangle"></i> Errors Found</h4>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    
    <!-- User Statistics -->
    <div class="card" style="margin-bottom: var(--space-6);">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-chart-bar"></i>
                User Statistics
            </h3>
        </div>
        <div style="padding: var(--space-6);">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: var(--space-4);">
                <div class="stat-box">
                    <div class="stat-number"><?php echo $stats['total_users'] ?? 0; ?></div>
                    <div class="stat-label">Total Users</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?php echo $stats['active_users'] ?? 0; ?></div>
                    <div class="stat-label">Active Users</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?php echo $stats['admin_count'] ?? 0; ?></div>
                    <div class="stat-label">Administrators</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?php echo $stats['manager_count'] ?? 0; ?></div>
                    <div class="stat-label">Managers</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?php echo $stats['staff_count'] ?? 0; ?></div>
                    <div class="stat-label">Staff Members</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?php echo $stats['active_last_30_days'] ?? 0; ?></div>
                    <div class="stat-label">Active (30 days)</div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Users Management -->
    <div class="card">
        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h3 class="card-title">
                    <i class="fas fa-users"></i>
                    System Users
                </h3>
                <p style="margin: 0; color: var(--gray-600); font-size: var(--font-size-sm);">
                    Manage user accounts, roles, and permissions
                </p>
            </div>
            <div style="display: flex; gap: var(--space-2);">
                <button class="btn btn-outline btn-sm" onclick="refreshUsers()">
                    <i class="fas fa-refresh"></i> Refresh
                </button>
                <button class="btn btn-outline btn-sm" onclick="showBulkActions()">
                    <i class="fas fa-tasks"></i> Bulk Actions
                </button>
            </div>
        </div>
        
        <!-- Bulk Actions Bar (Hidden by default) -->
        <div id="bulkActionsBar" style="display: none; background: var(--gray-50); padding: var(--space-4); border-bottom: 1px solid var(--gray-200);">
            <form method="POST" id="bulkActionForm">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="action" value="bulk_action">
                <div style="display: flex; align-items: center; gap: var(--space-3);">
                    <span>With selected users:</span>
                    <select name="bulk_action" class="form-select" style="width: auto;">
                        <option value="">Choose action...</option>
                        <option value="activate">Activate</option>
                        <option value="deactivate">Deactivate</option>
                        <option value="delete">Delete</option>
                    </select>
                    <button type="submit" class="btn btn-primary btn-sm">Apply</button>
                    <button type="button" class="btn btn-outline btn-sm" onclick="hideBulkActions()">Cancel</button>
                </div>
            </form>
        </div>
        
        <!-- Users Table -->
        <div style="padding: var(--space-6);">
            <?php if (empty($users)): ?>
                <div style="text-align: center; padding: var(--space-8);">
                    <i class="fas fa-users" style="font-size: 64px; color: var(--gray-300); margin-bottom: var(--space-4);"></i>
                    <h3 style="color: var(--gray-500);">No Users Found</h3>
                    <p style="color: var(--gray-400);">Get started by creating your first user account.</p>
                    <button class="btn btn-primary" onclick="showCreateUserModal()">
                        <i class="fas fa-user-plus"></i> Create First User
                    </button>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th style="width: 40px;">
                                    <input type="checkbox" id="selectAll" onchange="toggleAllUsers()">
                                </th>
                                <th>User</th>
                                <th>Contact</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Last Login</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td>
                                        <input type="checkbox" name="selected_users[]" value="<?php echo $user['id']; ?>" 
                                               class="user-checkbox" <?php echo $user['id'] == $_SESSION['user_id'] ? 'disabled' : ''; ?>>
                                    </td>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: var(--space-3);">
                                            <div style="width: 40px; height: 40px; background: var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">
                                                <?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <div style="font-weight: 500;"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name'], ENT_QUOTES, 'UTF-8'); ?></div>
                                                <div style="font-size: var(--font-size-sm); color: var(--gray-500);">@<?php echo htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8'); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div><?php echo htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8'); ?></div>
                                        <?php if ($user['phone']): ?>
                                            <div style="font-size: var(--font-size-sm); color: var(--gray-500);"><?php echo htmlspecialchars($user['phone'], ENT_QUOTES, 'UTF-8'); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo $user['role'] === 'admin' ? 'danger' : ($user['role'] === 'manager' ? 'warning' : 'info'); ?>">
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo $user['is_active'] ? 'success' : 'secondary'; ?>">
                                            <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($user['last_login']): ?>
                                            <div><?php echo formatDate($user['last_login'], 'M d, Y'); ?></div>
                                            <div style="font-size: var(--font-size-sm); color: var(--gray-500);"><?php echo formatDate($user['last_login'], 'g:i A'); ?></div>
                                        <?php else: ?>
                                            <span style="color: var(--gray-400);">Never</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div><?php echo formatDate($user['created_at'], 'M d, Y'); ?></div>
                                        <div style="font-size: var(--font-size-sm); color: var(--gray-500);"><?php echo formatDate($user['created_at'], 'g:i A'); ?></div>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: var(--space-1);">
                                            <button class="btn btn-outline btn-sm" onclick="editUser(<?php echo $user['id']; ?>)" title="Edit User">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-outline btn-sm" onclick="resetPassword(<?php echo $user['id']; ?>)" title="Reset Password">
                                                <i class="fas fa-key"></i>
                                            </button>
                                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                <button class="btn btn-outline btn-sm text-danger" onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8'); ?>')" title="Delete User">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Create User Modal -->
<div class="modal-overlay" id="createUserModal" style="display: none;">
    <div class="modal-container" style="max-width: 600px;">
        <div class="modal-header">
            <h3><i class="fas fa-user-plus"></i> Create New User</h3>
            <button type="button" onclick="hideCreateUserModal()" class="btn-close">&times;</button>
        </div>
        <form method="POST" id="createUserForm">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            <input type="hidden" name="action" value="create_user">
            
            <div class="modal-body" style="max-height: 400px; overflow-y: auto;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-4);">
                    <div class="form-group">
                        <label for="new_first_name" class="form-label">First Name <span style="color: var(--danger);">*</span></label>
                        <input type="text" id="new_first_name" name="first_name" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label for="new_last_name" class="form-label">Last Name <span style="color: var(--danger);">*</span></label>
                        <input type="text" id="new_last_name" name="last_name" class="form-input" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="new_username" class="form-label">Username <span style="color: var(--danger);">*</span></label>
                    <input type="text" id="new_username" name="username" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label for="new_email" class="form-label">Email <span style="color: var(--danger);">*</span></label>
                    <input type="email" id="new_email" name="email" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label for="new_phone" class="form-label">Phone Number</label>
                    <input type="tel" id="new_phone" name="phone" class="form-input">
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-4);">
                    <div class="form-group">
                        <label for="new_role" class="form-label">Role <span style="color: var(--danger);">*</span></label>
                        <select id="new_role" name="role" class="form-select" required>
                            <option value="">Select role...</option>
                            <option value="staff">Staff</option>
                            <option value="manager">Manager</option>
                            <option value="admin">Administrator</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="new_is_active" class="form-label">Account Status</label>
                        <div style="display: flex; align-items: center; gap: var(--space-2);">
                            <input type="checkbox" id="new_is_active" name="is_active" value="1" checked class="form-checkbox">
                            <label for="new_is_active" style="margin: 0;">Active</label>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="new_password" class="form-label">Password <span style="color: var(--danger);">*</span></label>
                    <input type="password" id="new_password" name="password" class="form-input" minlength="8" required>
                    <p style="font-size: var(--font-size-xs); color: var(--gray-500); margin-top: var(--space-1);">
                        Minimum 8 characters
                    </p>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="hideCreateUserModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Create User</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal-overlay" id="editUserModal" style="display: none;">
    <div class="modal-container" style="max-width: 600px;">
        <div class="modal-header">
            <h3><i class="fas fa-user-edit"></i> Edit User</h3>
            <button type="button" onclick="hideEditUserModal()" class="btn-close">&times;</button>
        </div>
        <form method="POST" id="editUserForm">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            <input type="hidden" name="action" value="update_user">
            <input type="hidden" name="user_id" id="edit_user_id">
            
            <div class="modal-body">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-4);">
                    <div class="form-group">
                        <label for="edit_first_name" class="form-label">First Name <span style="color: var(--danger);">*</span></label>
                        <input type="text" id="edit_first_name" name="first_name" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_last_name" class="form-label">Last Name <span style="color: var(--danger);">*</span></label>
                        <input type="text" id="edit_last_name" name="last_name" class="form-input" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="edit_email" class="form-label">Email <span style="color: var(--danger);">*</span></label>
                    <input type="email" id="edit_email" name="email" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_phone" class="form-label">Phone Number</label>
                    <input type="tel" id="edit_phone" name="phone" class="form-input">
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-4);">
                    <div class="form-group">
                        <label for="edit_role" class="form-label">Role <span style="color: var(--danger);">*</span></label>
                        <select id="edit_role" name="role" class="form-select" required>
                            <option value="staff">Staff</option>
                            <option value="manager">Manager</option>
                            <option value="admin">Administrator</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_is_active" class="form-label">Account Status</label>
                        <div style="display: flex; align-items: center; gap: var(--space-2);">
                            <input type="checkbox" id="edit_is_active" name="is_active" value="1" class="form-checkbox">
                            <label for="edit_is_active" style="margin: 0;">Active</label>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="hideEditUserModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Update User</button>
            </div>
        </form>
    </div>
</div>

<!-- Reset Password Modal -->
<div class="modal-overlay" id="resetPasswordModal" style="display: none;">
    <div class="modal-container" style="max-width: 400px;">
        <div class="modal-header">
            <h3><i class="fas fa-key"></i> Reset Password</h3>
            <button type="button" onclick="hideResetPasswordModal()" class="btn-close">&times;</button>
        </div>
        <form method="POST" id="resetPasswordForm">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            <input type="hidden" name="action" value="reset_password">
            <input type="hidden" name="user_id" id="reset_user_id">
            
            <div class="modal-body">
                <div class="form-group">
                    <label for="new_password_reset" class="form-label">New Password <span style="color: var(--danger);">*</span></label>
                    <input type="password" id="new_password_reset" name="new_password" class="form-input" minlength="8" required>
                    <p style="font-size: var(--font-size-xs); color: var(--gray-500); margin-top: var(--space-1);">
                        Minimum 8 characters
                    </p>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="hideResetPasswordModal()">Cancel</button>
                <button type="submit" class="btn btn-danger">Reset Password</button>
            </div>
        </form>
    </div>
</div>

<!-- Additional Styles -->
<style>
.stat-box {
    background: var(--gray-50);
    border-radius: var(--radius-lg);
    padding: var(--space-4);
    text-align: center;
    border: 1px solid var(--gray-200);
}

.stat-number {
    font-size: 24px;
    font-weight: 700;
    color: var(--primary);
    margin-bottom: var(--space-1);
}

.stat-label {
    font-size: var(--font-size-sm);
    color: var(--gray-600);
    font-weight: 500;
}

.btn-close {
    background: none;
    border: none;
    font-size: 24px;
    color: var(--gray-400);
    cursor: pointer;
    padding: 0;
    width: 24px;
    height: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.btn-close:hover {
    color: var(--gray-600);
}

.table-responsive {
    overflow-x: auto;
}

.table {
    width: 100%;
    border-collapse: collapse;
    margin: 0;
}

.table th,
.table td {
    padding: var(--space-3);
    text-align: left;
    border-bottom: 1px solid var(--gray-200);
}

.table th {
    background: var(--gray-50);
    font-weight: 600;
    color: var(--gray-700);
}

.table tbody tr:hover {
    background: var(--gray-50);
}
</style>

<!-- JavaScript -->
<script>
// Modal Functions
function showCreateUserModal() {
    document.getElementById('createUserModal').style.display = 'flex';
    setTimeout(() => document.getElementById('createUserModal').classList.add('show'), 10);
}

function hideCreateUserModal() {
    const modal = document.getElementById('createUserModal');
    modal.classList.remove('show');
    setTimeout(() => modal.style.display = 'none', 300);
    document.getElementById('createUserForm').reset();
}

function showEditUserModal() {
    document.getElementById('editUserModal').style.display = 'flex';
    setTimeout(() => document.getElementById('editUserModal').classList.add('show'), 10);
}

function hideEditUserModal() {
    const modal = document.getElementById('editUserModal');
    modal.classList.remove('show');
    setTimeout(() => modal.style.display = 'none', 300);
}

function showResetPasswordModal() {
    document.getElementById('resetPasswordModal').style.display = 'flex';
    setTimeout(() => document.getElementById('resetPasswordModal').classList.add('show'), 10);
}

function hideResetPasswordModal() {
    const modal = document.getElementById('resetPasswordModal');
    modal.classList.remove('show');
    setTimeout(() => modal.style.display = 'none', 300);
}

// User Management Functions
const users = <?php echo json_encode($users); ?>;

function editUser(userId) {
    const user = users.find(u => u.id == userId);
    if (user) {
        document.getElementById('edit_user_id').value = user.id;
        document.getElementById('edit_first_name').value = user.first_name;
        document.getElementById('edit_last_name').value = user.last_name;
        document.getElementById('edit_email').value = user.email;
        document.getElementById('edit_phone').value = user.phone || '';
        document.getElementById('edit_role').value = user.role;
        document.getElementById('edit_is_active').checked = user.is_active == '1';
        showEditUserModal();
    }
}

function resetPassword(userId) {
    document.getElementById('reset_user_id').value = userId;
    showResetPasswordModal();
}

function deleteUser(userId, username) {
    if (confirm(`Are you sure you want to delete user "${username}"?\n\nThis action cannot be undone.`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            <input type="hidden" name="action" value="delete_user">
            <input type="hidden" name="user_id" value="${userId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// Bulk Actions
function showBulkActions() {
    document.getElementById('bulkActionsBar').style.display = 'block';
}

function hideBulkActions() {
    document.getElementById('bulkActionsBar').style.display = 'none';
    document.getElementById('selectAll').checked = false;
    toggleAllUsers();
}

function toggleAllUsers() {
    const checkboxes = document.querySelectorAll('.user-checkbox:not(:disabled)');
    const selectAll = document.getElementById('selectAll').checked;
    
    checkboxes.forEach(checkbox => {
        checkbox.checked = selectAll;
    });
}

// Utility Functions
function refreshUsers() {
    window.location.reload();
}

function exportUsers() {
    // Create CSV export
    let csv = 'Name,Username,Email,Phone,Role,Status,Created,Last Login\n';
    
    users.forEach(user => {
        const name = `"${user.first_name} ${user.last_name}"`;
        const username = user.username;
        const email = user.email;
        const phone = user.phone || '';
        const role = user.role;
        const status = user.is_active === '1' ? 'Active' : 'Inactive';
        const created = user.created_at;
        const lastLogin = user.last_login || 'Never';
        
        csv += `${name},${username},${email},${phone},${role},${status},${created},${lastLogin}\n`;
    });
    
    // Download CSV
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `users_export_${new Date().toISOString().split('T')[0]}.csv`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
}

// Form Validation
document.getElementById('bulkActionForm').addEventListener('submit', function(e) {
    const selectedUsers = document.querySelectorAll('.user-checkbox:checked');
    const action = document.querySelector('[name="bulk_action"]').value;
    
    if (selectedUsers.length === 0) {
        e.preventDefault();
        alert('Please select at least one user.');
        return false;
    }
    
    if (!action) {
        e.preventDefault();
        alert('Please select an action to perform.');
        return false;
    }
    
    if (action === 'delete') {
        if (!confirm(`Are you sure you want to delete ${selectedUsers.length} users?\n\nThis action cannot be undone.`)) {
            e.preventDefault();
            return false;
        }
    }
    
    // Add selected user IDs to form
    selectedUsers.forEach((checkbox, index) => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'selected_users[]';
        input.value = checkbox.value;
        this.appendChild(input);
    });
});

// Close modals on ESC key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        hideCreateUserModal();
        hideEditUserModal();
        hideResetPasswordModal();
    }
});
</script>

<?php include '../../../includes/footer.php'; ?>